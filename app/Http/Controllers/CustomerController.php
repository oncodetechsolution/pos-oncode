<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Customer;
use App\Models\PaymentRecord; 

use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth; 


class CustomerController extends Controller
{
    public function index()
    {
        
        // $customers = Customer::all();
        // Instead of getting all customers, we paginate them, 15 per page.
        // We also order them by name for a consistent, user-friendly list.
        $customers = Customer::orderBy('name', 'asc')->paginate(15);
        return view('pages.customer', compact('customers'));

    }


    public function store(Request $request)
    {
         \Log::info('Image in request: ' . ($request->hasFile('image') ? 'YES' : 'NO'));
         \Log::info('Image file details: ', $request->file('image') ? [$request->file('image')] : []);

        $request->validate([
            'name' => 'required',          
            'phone' => ['nullable', 'regex:/^\d{10}$/'],
            'email' => [                
                'nullable',
                'email',
                Rule::unique('customers')->where(function ($query) {
                    return $query->where('tenant_id', auth()->user()->tenant_id);
                }),
            ],           
            'address' => 'nullable|string|max:255', 
             'type' => 'nullable|in:retail,wholesale',
            'image' => 'nullable|image',
            'note' => 'nullable'
        ]);

        // Generate customer ID
        $last = Customer::latest('id')->first();
        $nextId = $last ? $last->id + 1 : 1;
        $customerId = 'CUST' . str_pad($nextId, 4, '0', STR_PAD_LEFT);

        // Handle image upload
        // ✅ Get image content as binary
        $imageBinary = null;
        if ($request->hasFile('image')) {
            $imageBinary = file_get_contents($request->file('image')->getRealPath());
            \Log::info('Uploading customer image (binary): ' . $request->file('image')->getClientOriginalName());
        }


        // Create customer
        Customer::create([
            'customer_id' => $customerId,
            'name' => $request->name,
            'phone' => $request->phone,
            'email' => $request->email,
            'address' => $request->address,
            'type' => $request->type,
            'note' => $request->note,
            'image' => $imageBinary, // ✅ BLOB field
        ]);

        return redirect()->route('customers.index')->with('success', 'Customer added successfully.');
    }



    public function show(Request $request, $id) // <-- 2. ACCEPT Request
    {
        $customer = Customer::findOrFail($id);

        $isCashCustomer = (strtolower($customer->name) === 'cash');

        // --- START: MODIFIED FINANCIAL SUMMARY LOGIC ---
        // Determine the description to search for in payment_records
        $descriptionToQuery = $isCashCustomer ? 'Cash Sale' : $customer->name;

        // --- START: NEW FINANCIAL SUMMARY LOGIC ---
        // Get all payment records for this customer to calculate totals.
        // We do this separately from the paginated query to get the overall summary.
        $allPaymentRecords = PaymentRecord::where('type', 'income')
                                        //   ->where('description', $customer->name);
                                        ->where('description', $descriptionToQuery);

        // Calculate the totals using efficient database SUM aggregates.
        $totalPurchase = $allPaymentRecords->sum('subtotal');
        $totalPaid = $allPaymentRecords->sum('paid_amount');
        $totalDue = $allPaymentRecords->sum('due_amount'); // This is the most accurate way

        // Determine the due status based on the total due.
        // $dueStatus = $totalDue > 0 ? 'Pending' : 'Completed';
        $dueStatus = $isCashCustomer ? 'N/A' : ($totalDue > 0 ? 'Pending' : 'Completed');
        // --- 3. ADD THIS ENTIRE BLOCK FOR PAYMENT RECORDS ---
        $statusFilter = $request->input('status', 'all'); // Default to 'all'

        // Start the query for payment records related to this customer
        $paymentRecordsQuery = PaymentRecord::where('type', 'income')
                                            ->where('description', $customer->name)
                                            ->orderBy('payment_date', 'desc');

        // Apply the status filter
        if ($statusFilter === 'completed') {
            $paymentRecordsQuery->where('due_amount', '<=', 0);
        } elseif ($statusFilter === 'pending') {
            $paymentRecordsQuery->where('due_amount', '>', 0);
        }
        // If 'all', no additional where clause is needed.

        // Paginate the results, 20 per page
        // $paymentRecords = $paymentRecordsQuery->paginate(20);
        $paymentRecords = $paymentRecordsQuery->paginate(10);
        // --- END OF NEW BLOCK ---

        return view('pages.customer-view', [
            'customer' => $customer,
            'paymentRecords' => $paymentRecords, // <-- 4. PASS PAGINATED RECORDS
            'statusFilter' => $statusFilter,   // <-- 5. PASS CURRENT FILTER FOR THE VIEW
            // --- PASS THE NEW VARIABLES TO THE VIEW ---
            'totalPurchase' => $totalPurchase,
            'totalPaid' => $totalPaid,
            'totalDue' => $totalDue,
            'dueStatus' => $dueStatus,
        ]);
    }


    
    public function update(Request $request, $id)
    {
        $customer = Customer::findOrFail($id);

        $request->validate([
            'name' => 'required', 
            'phone' => ['nullable', 'regex:/^\d{10}$/'],
            'email' => [
                'nullable',
                'email',
                Rule::unique('customers')->ignore($customer->id)->where(function ($query) {
                    return $query->where('tenant_id', auth()->user()->tenant_id);
                }),
            ],

            'address' => 'nullable|string|max:255', 
             'type' => 'nullable|in:retail,wholesale',
            'image' => 'nullable|image', 
            'note' => 'nullable'
        ]);

        // ✅ Update binary image if provided
        if ($request->hasFile('image')) {
            $imageBinary = file_get_contents($request->file('image')->getRealPath());
            $customer->image = $imageBinary;
        }

        
        $customer-> name = $request->name;
        $customer-> phone = $request->phone;
        $customer-> email = $request->email;
        $customer-> address = $request->address;
        $customer-> type = $request->type;
        $customer-> note = $request->note;

        $customer->save();


        return redirect()->route('customers.index')->with('success', 'Customer updated successfully');
    }

    

    public function destroy(Request $request)
    {
        $ids = json_decode($request->ids); // ✅ Decode the JSON to array

        if (!is_array($ids)) {
            return back()->with('error', 'Invalid customer ID list.');
        }

        Customer::whereIn('customer_id', $ids)->delete(); // ✅ Use correct field name

        return back()->with('success', 'Selected customers deleted successfully.');
    }


    public function create()
    {
        return view('pages.customer-form'); // No data passed, it's Add
    }

    public function edit($id)
    {
        $customer = Customer::findOrFail($id);
        return view('pages.customer-form', compact('customer')); // Pass existing data
    }



    public function toggleStatus(Request $request)
    {
        $customer = Customer::where('customer_id', $request->id)->first();
        if (!$customer) {
            return response()->json(['error' => 'Customer not found'], 404);
        }

        $customer->status = $customer->status === 'active' ? 'inactive' : 'active';
        $customer->save();

        return response()->json(['status' => $customer->status]);
    }

    

    public function search(Request $request)
    {
        $term = $request->input('q');

        if (!$term || strlen($term) < 2) {
            return response()->json([]);
        }

        $tenantId = Auth::user()->tenant_id;

        // ✅ THE DEFINITIVE FIX:
        // 1. Explicitly check for the tenant_id first. This is bulletproof and cannot fail.
        // 2. Use a nested `where` closure to group the OR conditions correctly.
        $results = Customer::where('tenant_id', $tenantId)
            ->where(function ($query) use ($term) {
                $query->where('name', 'LIKE', "%{$term}%")
                      ->orWhere('email', 'LIKE', "%{$term}%")
                      ->orWhere('phone', 'LIKE', "%{$term}%");
            })
            ->limit(10)
            ->get();

        return response()->json($results);
    }


}
