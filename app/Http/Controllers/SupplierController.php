<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Models\PaymentRecord; // <-- 1. IMPORT PaymentRecord MODEL

class SupplierController extends Controller
{
    public function index()
    {
        // $suppliers = Supplier::all();
        $suppliers = Supplier::orderBy('name', 'asc')->paginate(15);

        $totalSuppliers = Supplier::count();
        
        $activeSuppliers = Supplier::where('status', 'active')->count();
        $totalOrders = Supplier::sum('total_orders');

        return view('pages.supplier', compact('suppliers', 'totalSuppliers', 'activeSuppliers', 'totalOrders'));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            // 'email' => 'required|email|unique:suppliers,email',
            'email' => [
                'required',
                'email',
                Rule::unique('suppliers')->where(function ($query) {
                    return $query->where('tenant_id', auth()->user()->tenant_id);
                }),
            ],
            'phone' => 'required|string|max:20',
            // 'address' => 'required|string',
            // 'status' => 'required|in:active,inactive',
            // 'category' => 'required|string|max:255',
            // 'rating' => 'required|numeric|min:0|max:5',
            // 'total_orders' => 'required|integer|min:0'
            'address' => 'nullable|string',
            'status' => 'nullable|in:active,inactive',
            'category' => 'nullable|string|max:255',
            // 'rating' and 'total_orders' are removed as they are now automated/defaulted
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

      $supplier = Supplier::create([
            'name' => $request->name,
            'email' => $request->email,
            'contact_number' => $request->phone,
            'address' => $request->address,
            // 'status' => $request->status,
            'status' => $request->status ?? 'active', // Default to active if not provided
            'category' => $request->category,
            // 'rating' => $request->rating,
            // 'total_orders' => $request->total_orders
             'rating' => 0, // Default value
            'total_orders' => 0 // Default value
        ]);
        return response()->json([
            'success' => true,
            'message' => 'Supplier added successfully',
            'data' => $supplier
        ]);
    }

    public function update(Request $request, $id)
    {
        $supplier = Supplier::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            // 'email' => 'required|email|unique:suppliers,email,'.$supplier->id,
            'email' => [
                'required',
                'email',
                Rule::unique('suppliers')->ignore($supplier->id)->where(function ($query) {
                    return $query->where('tenant_id', auth()->user()->tenant_id);
                }),
            ],
            'phone' => 'required|string|max:20',
            // 'address' => 'required|string',
            // 'status' => 'required|in:active,inactive',
            // 'category' => 'required|string|max:255',
            //  'rating' => 'required|numeric|min:0|max:5',
            // 'total_orders' => 'required|integer|min:0'
             'address' => 'nullable|string',
            'status' => 'nullable|in:active,inactive',
            'category' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

       $supplier->update([
            'name' => $request->name,
            'email' => $request->email,
            'contact_number' => $request->phone,
            'address' => $request->address,
            'status' => $request->status,
            'category' => $request->category,
            // 'rating' => $request->rating,
            // 'total_orders' => $request->total_orders
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Supplier updated successfully',
            'data' => $supplier
        ]);
    }

    public function destroy($id)
    {
        $supplier = Supplier::findOrFail($id);
        $supplier->delete();

        return response()->json([
            'success' => true,
            'message' => 'Supplier deleted successfully'
        ]);
    }

    public function search(Request $request)
    {
        $search = $request->input('search');
        
        $suppliers = Supplier::where('name', 'like', "%$search%")
            ->orWhere('email', 'like', "%$search%")
            ->orWhere('contact_number', 'like', "%$search%")
            ->orWhere('category', 'like', "%$search%")
            ->get();

        return response()->json($suppliers);
    }

    public function liveSearch(Request $request)
{
    $term = $request->input('search');

    if (!$term || strlen($term) < 2) {
        return response()->json([]);
    }

    $suppliers = Supplier::where('tenant_id', auth()->user()->tenant_id)
        ->where(function ($query) use ($term) {
            $query->where('name', 'like', "%{$term}%")
                  ->orWhere('contact_number', 'like', "%{$term}%")
                  ->orWhere('email', 'like', "%{$term}%");
        })
        ->limit(10)
        ->get(['id', 'name', 'contact_number as phone']); // Only the fields needed for the frontend

    return response()->json($suppliers);
}

/**
     *  <-- 2. ADD THIS ENTIRE NEW METHOD -->
     * Display the specified supplier and their payment history.
     */
    public function show(Request $request, $id)
    {
        $supplier = Supplier::findOrFail($id);
        $isCashSupplier = (strtolower($supplier->name) === 'cash');

        // Determine the description to search for in payment_records
        $descriptionToQuery = $isCashSupplier ? 'Cash Purchase' : $supplier->name;

        // --- Financial Summary Logic ---
        $allPaymentRecords = PaymentRecord::where('type', 'expense')
                                          ->where('description', $descriptionToQuery);
        $totalPurchase = $allPaymentRecords->sum('subtotal');
        $totalPaid = $allPaymentRecords->sum('paid_amount');
        $totalDue = $allPaymentRecords->sum('due_amount');
        $dueStatus = $isCashSupplier ? 'N/A' : ($totalDue > 0 ? 'Pending' : 'Completed');

        // --- Pagination & Filtering Logic ---
        $statusFilter = $request->input('status', 'all');
        $paymentRecordsQuery = PaymentRecord::where('type', 'expense')
                                            ->where('description', $descriptionToQuery)
                                            ->orderBy('payment_date', 'desc');

        if ($statusFilter === 'completed') {
            $paymentRecordsQuery->where('due_amount', '<=', 0);
        } elseif ($statusFilter === 'pending') {
            $paymentRecordsQuery->where('due_amount', '>', 0);
        }

        // Paginate with 15 items per page as requested
        $paymentRecords = $paymentRecordsQuery->paginate(15);

        return view('pages.supplier-view', [
            'supplier' => $supplier,
            'paymentRecords' => $paymentRecords,
            'statusFilter' => $statusFilter,
            'totalPurchase' => $totalPurchase,
            'totalPaid' => $totalPaid,
            'totalDue' => $totalDue,
            'dueStatus' => $dueStatus,
        ]);
    }

}