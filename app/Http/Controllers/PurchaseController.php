<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\DraftOrder;
use App\Models\DraftOrderItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Supplier; // ✅ ADD: Import the Supplier model
use App\Traits\RecordsPayments; // <-- ADD THIS
use App\Models\BankAccount; // <-- 1. IMPORT THE MODEL
use App\Traits\ManagesBankAccountTransactions;
use App\Models\ShopProfile;
use App\Models\PaymentRecord;
use App\Models\BankTransaction;
use App\Models\Inventory;
use App\Models\Grn; 

class PurchaseController extends Controller
{
    use RecordsPayments; // <-- AND THIS

    use ManagesBankAccountTransactions;

    public function create()
    {
        // Fetch data needed for the form
        // $defaultSupplier = Supplier::where('name', 'Cash')->first();
        $bankAccounts = BankAccount::all(); // HasTenantScope handles filtering

        return view('pages.purchase', [
            // 'defaultSupplier' => $defaultSupplier,
            'bankAccounts' => $bankAccounts,
        ]);
    }

    
    
    /**
     * ✅ FINAL UNIFIED STORE METHOD
     * This single method handles Manual Invoices, GRN-based Invoices, and saving Drafts for both.
     * It contains the definitive fix for the bank balance issue.
     */
    
    public function store(Request $request)
    {
        // This part remains unchanged
        if (empty($request->supplier_id)) {
            $tenantId = auth()->user()->tenant_id;
            $supplier = Supplier::firstOrCreate(
                ['name' => 'Cash', 'tenant_id' => $tenantId],
                ['email' => 'cash@supplier.local', 'contact_number' => $request->supplier_phone ?? '0000000000', 'address' => 'N/A', 'category' => 'default', 'rating' => 0.0, 'total_orders' => 0, 'status' => 'active']
            );
            $request->merge(['supplier_id' => $supplier->id]);
        }
        
        // Determine if this is a GRN workflow *before* validation
        $isGrnWorkflow = $request->has('grn_ids') && !empty($request->grn_ids);

        // ✅✅✅ THE ONLY CHANGE IS IN THE VALIDATION RULES ✅✅✅
        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'purchase_date' => 'required|date',
            'due_date' => 'nullable|date|after_or_equal:purchase_date',
            'supplier_invoice_no' => 'required|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.item_code' => 'required|string',
            'items.*.quantity' => 'required|numeric|min:0',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.tax' => 'nullable|numeric|min:0',
            'items.*.discount' => 'nullable|numeric|min:0',
            'items.*.total' => 'required|numeric',
            'summary_discount' => 'nullable|numeric|min:0',
            'summary_cash' => 'nullable|numeric|min:0',
            'summary_subtotal' => 'required|numeric',
            'bank_account_id' => 'nullable|exists:bank_accounts,id',
            'reference_id' => 'nullable|string|max:255',
            'grn_ids' => 'nullable|array',
            'grn_ids.*' => 'exists:grns,id',
            // This is the backend safeguard. It uses a conditional rule.
            // It says the action can be 'generate' or 'draft', BUT...
            // ...WHEN $isGrnWorkflow is true, it adds another rule that says the action MUST be 'generate'.
            'action' => [
                'required',
                'in:generate,draft',
                \Illuminate\Validation\Rule::when($isGrnWorkflow, ['in:generate'])
            ],
        ], [
            // This provides a user-friendly error message if the rule fails.
            'action.in' => 'Saving as a draft is not allowed for GRN-based invoices.'
        ]);

        // The rest of your method logic is already correct and does not need to be changed.
        DB::beginTransaction();
        try {
            $cashDiscount = floatval($validated['summary_discount'] ?? 0);
            $finalSubtotal = floatval($validated['summary_subtotal']);

            if ($validated['action'] === 'draft') {
                // This block will now ONLY execute for manual invoices.
                $lastDraft = DraftOrder::lockForUpdate()->orderBy('id', 'desc')->first();
                $nextId = $lastDraft ? ((int) substr($lastDraft->draft_order_id, 3)) + 1 : 1;
                // $newDraftId = 'DPO' . str_pad($nextId, 4, '0', STR_PAD_LEFT);
                $newDraftId = 'DPI' . str_pad($nextId, 4, '0', STR_PAD_LEFT);

                $draft = DraftOrder::create([
                    'draft_order_id' => $newDraftId,
                    'supplier_id' => $validated['supplier_id'],
                    'purchase_date' => $validated['purchase_date'],
                    'due_date' => $validated['due_date'],
                    'subtotal' => $finalSubtotal,
                    'cash_discount' => $cashDiscount,
                    'supplier_invoice_no' => $validated['supplier_invoice_no'],
                ]);
                foreach ($validated['items'] as $item) {
                    if (floatval($item['quantity']) > 0) {
                        DraftOrderItem::create(['draft_order_id' => $draft->id, 'item_code' => $item['item_code'], 'quantity' => $item['quantity'], 'unit_price' => $item['unit_price'], 'tax' => $item['tax'] ?? 0, 'discount' => $item['discount'] ?? 0, 'total' => $item['total']]);
                    }
                }
                DB::commit();
                return redirect()->route('purchase.history')->with('success', 'Draft purchase saved successfully.');
            }

            // --- GENERATE INVOICE LOGIC (Handles both workflows) ---
            $lastOrder = Order::lockForUpdate()->orderBy('id', 'desc')->first();
            $nextId = $lastOrder ? ((int) substr($lastOrder->order_id, 3)) + 1 : 1;
            // $newOrderId = 'ORD' . str_pad($nextId, 4, '0', STR_PAD_LEFT);
            $newOrderId = 'PIV' . str_pad($nextId, 4, '0', STR_PAD_LEFT);

            $order = Order::create([
                'order_id' => $newOrderId,
                'supplier_id' => $validated['supplier_id'],
                'purchase_date' => $validated['purchase_date'],
                'due_date' => $validated['due_date'],
                'supplier_invoice_no' => $validated['supplier_invoice_no'],
                'subtotal' => $finalSubtotal,
                'cash_discount' => $cashDiscount,
            ]);
            $supplier = Supplier::find($validated['supplier_id']);
            if ($supplier) {
                $supplier->increment('total_orders');
            }
            foreach ($validated['items'] as $item) {
                if (floatval($item['quantity']) <= 0) continue;
                OrderItem::create(['order_id' => $order->id, 'item_code' => $item['item_code'], 'quantity' => $item['quantity'], 'unit_price' => $item['unit_price'], 'tax' => $item['tax'] ?? 0, 'discount' => $item['discount'] ?? 0, 'total' => $item['total']]);
                if (!$isGrnWorkflow) {
                    Inventory::where('id', $item['item_code'])->lockForUpdate()->increment('stock_quantity', $item['quantity']);
                }
            }
            if ($isGrnWorkflow) {
                $order->grns()->attach($validated['grn_ids']);
            }
            if (floatval($request->input('summary_cash', 0)) <= 0) {
                $request->merge(['summary_cash' => $finalSubtotal]);
            }
            $this->recordPayment('expense', $request, $order, $supplier->name);
            $this->updateBankAccountBalance('expense', $request, $supplier->name, $order);
            DB::commit();
            return redirect()->route('purchase.preview', ['id' => $order->id, 'print' => 'true'])->with('success', 'Purchase invoice created successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Unified PurchaseController@store failed', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return redirect()->back()->with('error', 'Something went wrong: ' . $e->getMessage());
        }
    }

    

public function history(Request $request)
{
    $tenantId = auth()->user()->tenant_id;

    // Get all filter inputs from the request
    $startDate = $request->input('start_date');
    $endDate = $request->input('end_date');
    $searchTerm = $request->input('search'); // Get the search term

    // Start the base queries
    $draftQuery = \App\Models\DraftOrder::with('supplier')->where('tenant_id', $tenantId);
    // $confirmedQuery = \App\Models\Order::with('supplier')->where('tenant_id', $tenantId);
    // ✅ MODIFIED: Eager load the 'paymentRecord' polymorphic relationship
    $confirmedQuery = \App\Models\Order::with(['supplier', 'grns', 'paymentRecord'])->where('tenant_id', $tenantId);


    // Apply date filter using whereDate for robustness
    if ($startDate && $endDate) {
        $draftQuery->whereDate('purchase_date', '>=', $startDate)->whereDate('purchase_date', '<=', $endDate);
        $confirmedQuery->whereDate('purchase_date', '>=', $startDate)->whereDate('purchase_date', '<=', $endDate);
    }

    // Apply search term filter to both queries
    if ($searchTerm) {
        $draftQuery->where(function ($query) use ($searchTerm) {
            $query->where('draft_order_id', 'like', "%{$searchTerm}%")
                  ->orWhereHas('supplier', function ($q) use ($searchTerm) {
                      $q->where('name', 'like', "%{$searchTerm}%");
                  });
        });
        $confirmedQuery->where(function ($query) use ($searchTerm) {
            $query->where('order_id', 'like', "%{$searchTerm}%")
                  ->orWhereHas('supplier', function ($q) use ($searchTerm) {
                      $q->where('name', 'like', "%{$searchTerm}%");
                  });
        });
    }

    // ✅ FIX: Execute the queries *after* all filters have been applied.
    // The redundant, incorrect queries have been removed.
    // $draftOrders = $draftQuery->orderByDesc('id')->get();
    // $confirmedOrders = $confirmedQuery->orderByDesc('id')->get();

     $draftOrders = $draftQuery->orderByDesc('id')->paginate(15, ['*'], 'draft_page');
    $confirmedOrders = $confirmedQuery->orderByDesc('id')->paginate(15, ['*'], 'confirmed_page');

    // ✅ NEW: Pass the list of bank accounts to the view for the modal dropdown
    $bankAccounts = BankAccount::where('name', '!=', 'Cash')->get();

    return view('pages.purchase-history', compact('draftOrders', 'confirmedOrders', 'bankAccounts'));

    // return view('pages.purchase-history', compact('draftOrders', 'confirmedOrders'));
}
   

/**
     * ✅ NEW METHOD
     * Updates the payment details for a GRN-based finalized invoice.
     */
    public function updateGrnPayment(Request $request, Order $order)
    {
        // Backend Safeguard: Ensure this is a GRN-based invoice
        if ($order->grns->isEmpty()) {
            return redirect()->route('purchase.history')
                ->with('error', 'This action is only allowed for GRN-based invoices.');
        }

        $validated = $request->validate([
            'summary_discount' => 'required|numeric|min:0',
            'summary_cash' => 'required|numeric|min:0',
            'bank_account_id' => 'nullable|exists:bank_accounts,id',
            'reference_id' => 'nullable|string|max:255',
        ]);

        DB::beginTransaction();
        try {
            // Step 1: Reverse the old payment and bank transactions
            $this->reversePaymentTransactions($order);

            // Step 2: Calculate new totals and update the order
            $originalTotal = $order->subtotal + $order->cash_discount;
            $newDiscount = floatval($validated['summary_discount']);
            $newSubtotal = $originalTotal - $newDiscount;

            $order->update([
                'cash_discount' => $newDiscount,
                'subtotal' => $newSubtotal,
            ]);

            // Step 3: Create new payment and bank transactions using the traits
            // The traits require 'summary_subtotal' in the request, so we add it.
            $request->merge(['summary_subtotal' => $newSubtotal]);

            $this->recordPayment('expense', $request, $order, $order->supplier->name);
            $this->updateBankAccountBalance('expense', $request, $order->supplier->name, $order);

            DB::commit();
            return redirect()->route('purchase.history')->with('success', 'Payment details for PI ' . $order->order_id . ' updated successfully!');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('GRN Payment Update Failed', ['error' => $e->getMessage(), 'order_id' => $order->id]);
            return redirect()->back()->with('error', 'Failed to update payment details: ' . $e->getMessage());
        }
    }

    /**
     * ✅ NEW HELPER METHOD
     * Reverses only the financial transactions of a given purchase order.
     */
    private function reversePaymentTransactions(Order $order)
    {
        // Reverse Bank Transaction and update Bank Balance
        $bankTx = $order->bankTransaction; // Uses the accessor
        if ($bankTx) {
            $account = BankAccount::find($bankTx->bank_account_id);
            if ($account) {
                // For an expense ('credit' type in bank_transactions), we add the money back.
                if ($bankTx->type === 'credit') {
                    $account->increment('available_balance', $bankTx->amount);
                }
            }
            $bankTx->delete();
        }

        // Reverse Payment Record
        if (strtolower($order->supplier->name) === 'cash') {
            $cashRecord = PaymentRecord::where('description', 'Cash Purchase')->where('type', 'expense')->first();
            if ($cashRecord && $bankTx) {
                // For aggregate cash records, we decrement the values
                $originalTotal = $order->subtotal + $order->cash_discount;
                $originalDue = $originalTotal - $bankTx->amount;

                $cashRecord->decrement('subtotal', $originalTotal);
                $cashRecord->decrement('paid_amount', $bankTx->amount);
                $cashRecord->decrement('due_amount', $originalDue);
            }
        } else {
            // For individual records, we simply delete it
            PaymentRecord::where('source_type', Order::class)->where('source_id', $order->id)->delete();
        }
    }
    

public function preview($id)
{
    $tenantId = auth()->user()->tenant_id;

    $order = Order::with(['supplier', 'items'])
        ->where('id', $id)
        ->where('tenant_id', $tenantId)
        ->firstOrFail();

    // ✅ ADD: Fetch the current tenant's shop profile.
        $shopProfile = ShopProfile::first();
    


    return view('pages.purchase-preview', compact('order','shopProfile'));
}

// Show draft edit form with data prefilled


public function edit($id)
    {
        // ✅ BUG FIX: Eager load the nested 'inventory' and the 'supplier' relationships.
        // This is the crucial fix that provides all necessary data to the edit form.
        $draft = DraftOrder::with(['items.inventory', 'supplier'])->findOrFail($id);
        
        // By loading the supplier with the draft, we can use $draft->supplier in the view.
        // We will make the view use this, which solves the `$defaultSupplier` being null.
        $defaultSupplier = $draft->supplier;

        $bankAccounts = BankAccount::all();
        // Pass both to the view. This ensures the view has what it needs for editing,
        // without changing how the create page works.
        return view('pages.purchase', compact('draft', 'defaultSupplier','bankAccounts'));
    }

// Update draft OR generate order from draft (like store but for update)
public function update(Request $request, $id)
{
    $tenantId = auth()->user()->tenant_id;

    // Validate input same as store
    $validated = $request->validate([
        'supplier_id' => 'required|exists:suppliers,id',
        'purchase_date' => 'required|date',
        'due_date' => 'nullable|date|after_or_equal:purchase_date',
        'items' => 'required|array|min:1',
        'items.*.item_code' => 'required|string',
        'items.*.quantity' => 'required|numeric|min:1',
        'items.*.unit_price' => 'required|numeric|min:0',
        'items.*.tax' => 'nullable|numeric|min:0',
        'items.*.discount' => 'nullable|numeric|min:0',
        'items.*.total' => 'required|numeric|min:0',
        'summary_discount' => 'nullable|numeric|min:0',
        'summary_cash' => 'nullable|numeric|min:0',
        'summary_balance' => 'nullable|numeric',
        'summary_subtotal' => 'nullable|numeric',
        'action' => 'required|in:generate,draft',
        'bank_account_id' => 'nullable|exists:bank_accounts,id',
        'reference_id' => 'nullable|string|max:255',
    ]);

    DB::beginTransaction();

    try {
        $draft = DraftOrder::where('id', $id)->where('tenant_id', $tenantId)->firstOrFail();

        $subtotal = collect($validated['items'])->sum('total');
        $cashDiscount = floatval($validated['summary_discount'] ?? 0);

        if ($validated['action'] === 'draft') {
            // Update existing draft
            $draft->update([
                'supplier_id' => $validated['supplier_id'],
                'purchase_date' => $validated['purchase_date'],
                'due_date' => $validated['due_date'],
                'subtotal' => $subtotal - $cashDiscount,
                'cash_discount' => $cashDiscount,
            ]);

            // Delete old draft items
            DraftOrderItem::where('draft_order_id', $draft->id)->delete();

            // Insert new draft items
            foreach ($validated['items'] as $item) {
                DraftOrderItem::create([
                    'draft_order_id' => $draft->id,
                    'item_code' => $item['item_code'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'tax' => $item['tax'] ?? 0,
                    'discount' => $item['discount'] ?? 0,
                    'total' => $item['total'],
                ]);
            }

            DB::commit();
            return redirect()->route('purchase.history')->with('success', 'Draft updated successfully.');
        } else {
            // Generate order from draft and delete draft after success

            // Get next order ID
            $lastOrder = Order::lockForUpdate()->orderBy('id', 'desc')->first();
            $nextId = $lastOrder ? ((int) substr($lastOrder->order_id, 3)) + 1 : 1;
            $newOrderId = 'ORD' . str_pad($nextId, 4, '0', STR_PAD_LEFT);

            // Create order
            $order = Order::create([
                'order_id' => $newOrderId,
                'supplier_id' => $validated['supplier_id'],
                'purchase_date' => $validated['purchase_date'],
                'due_date' => $validated['due_date'],
                'subtotal' => $subtotal - $cashDiscount,
                'cash_discount' => $cashDiscount,
            ]);

            // ✅ ADDED: Increment the total_orders count for the supplier
                $supplier = Supplier::find($validated['supplier_id']);
                if ($supplier) {
                    $supplier->increment('total_orders');
                }

            // Create order items & increment stock
            foreach ($validated['items'] as $item) {
                $inventory = \App\Models\Inventory::where('id', $item['item_code'])
                    ->where('tenant_id', $tenantId)
                    ->lockForUpdate()
                    ->first();

                if (!$inventory) {
                    throw new \Exception("Inventory item not found for ID: {$item['item_code']}");
                }

                OrderItem::create([
                    'order_id' => $order->id,
                    'item_code' => $inventory->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'tax' => $item['tax'] ?? 0,
                    'discount' => $item['discount'] ?? 0,
                    'total' => $item['total'],
                    'tenant_id' => $tenantId
                ]);

                $inventory->update([
                    'stock_quantity' => $inventory->stock_quantity + $item['quantity']
                ]);
            }

            // ✅ NEW: Record the expense payment after the order is successfully created
            $this->recordPayment('expense', $request, $order, $supplier->name);
            // <-- UPDATED: Pass the supplier name to the new method -->
            // $this->updateBankAccountBalance('expense', $request, $supplier->name);
            // Workflow 2: Updates bank balance and creates bank_transaction record
            $this->updateBankAccountBalance('expense', $request, $supplier->name, $order);


            // Delete draft items & draft itself
            DraftOrderItem::where('draft_order_id', $draft->id)->delete();
            $draft->delete();

            DB::commit();
            // return redirect()->route('purchase.preview', $order->id)->with('success', 'Purchase order generated from draft successfully.');

            // ✅ NEW REDIRECT: Add the 'print=true' parameter
            return redirect()->route('purchase.preview', ['id' => $order->id, 'print' => 'true'])->with('success', 'Purchase order created successfully!');

        }
    } catch (\Exception $e) {
        DB::rollBack();
        \Log::error('PurchaseController@update failed', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
        return redirect()->back()->with('error', 'Something went wrong: ' . $e->getMessage());
    }
}

    // ✅ START: NEW METHOD TO SHOW EDIT FORM FOR A FINALIZED ORDER
    public function editFinal(Order $order)
    {
        // ✅✅✅ BACKEND SAFEGUARD - POINT #1 OF THE PLAN ✅✅✅
        // Eager load the grns relationship to check if any are associated.
        $order->load('grns');

        // If the collection of grns is not empty, it's a GRN-based invoice.
        if ($order->grns->isNotEmpty()) {
            // Redirect back to the history page with an error message.
            return redirect()->route('purchase.history')
                ->with('error', 'GRN-based invoices cannot be edited.');
        }
        // ✅✅✅ END OF SAFEGUARD ✅✅✅

        $order->load('supplier', 'items.inventory');
        $bankAccounts = BankAccount::all();

        // Reuse the purchase form by passing the $order object as 'draft'
        return view('pages.purchase', [
            'draft' => $order,
            'defaultSupplier' => $order->supplier, // Ensure the supplier is correctly passed
            'bankAccounts' => $bankAccounts
        ]);
    }
    // ✅ END: NEW EDIT METHOD

    // ✅ START: NEW METHOD TO UPDATE A FINALIZED ORDER
    public function updateFinal(Request $request, Order $order)
    {
        // ✅✅✅ BACKEND SAFEGUARD - POINT #1 OF THE PLAN ✅✅✅
        $order->load('grns');
        if ($order->grns->isNotEmpty()) {
            return redirect()->route('purchase.history')
                ->with('error', 'Cannot update a GRN-based invoice.');
        }
        // ✅✅✅ END OF SAFEGUARD ✅✅✅

        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'purchase_date' => 'required|date',
            'due_date' => 'nullable|date',
            'items' => 'required|array|min:1',
            'items.*.item_code' => 'required|exists:inventories,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.tax' => 'nullable|numeric|min:0',
            'items.*.discount' => 'nullable|numeric|min:0',
            'items.*.total' => 'required|numeric|min:0',
            'summary_discount' => 'nullable|numeric|min:0',
            'bank_account_id' => 'nullable|exists:bank_accounts,id',
            'reference_id' => 'nullable|string|max:255',
        ]);

        DB::beginTransaction();
        try {
            // STEP 1: Reverse the original order's impact
            $this->reverseOrderTransactions($order);

            // STEP 2: Update the order with new data and re-apply impacts
            $cashDiscount = floatval($validated['summary_discount'] ?? 0);
            $subtotal = collect($validated['items'])->sum('total');

            $order->update([
                'supplier_id' => $validated['supplier_id'],
                'purchase_date' => $validated['purchase_date'],
                'due_date' => $validated['due_date'],
                'subtotal' => $subtotal - $cashDiscount,
                'cash_discount' => $cashDiscount,
            ]);

            // Re-create items and update stock
            $order->items()->delete();
            foreach ($validated['items'] as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'item_code' => $item['item_code'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'tax' => $item['tax'] ?? 0,
                    'discount' => $item['discount'] ?? 0,
                    'total' => $item['total'],
                ]);
                Inventory::where('id', $item['item_code'])->lockForUpdate()->increment('stock_quantity', $item['quantity']);
            }

            // Record new payment and update bank balance
            $supplier = Supplier::find($validated['supplier_id']);

            // Apply the same "full payment" logic here for consistency
            // if (floatval($request->input('summary_cash', 0)) <= 0) {
            //     $request->merge(['summary_cash' => $finalSubtotal]);
            // }

            $this->recordPayment('expense', $request, $order, $supplier->name);
            $this->updateBankAccountBalance('expense', $request, $supplier->name, $order);

            DB::commit();
            return redirect()->route('purchase.history')->with('success', 'Purchase Order ' . $order->order_id . ' updated successfully!');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Purchase order update failed', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return back()->with('error', 'Failed to update purchase order: ' . $e->getMessage());
        }
    }
    // ✅ END: NEW UPDATE METHOD

    // ✅ START: REUSABLE HELPER METHOD FOR REVERSING TRANSACTIONS
    /**
     * Reverses the financial and inventory effects of a given purchase order.
     *
     * @param Order $order
     * @return void
     */
    private function reverseOrderTransactions(Order $order)
    {
        // Step A: Reverse Bank Transaction and update Bank Balance
        $descriptionPattern = "Payment for " . $order->order_id . "%";
        $bankTx = BankTransaction::where('description', 'like', $descriptionPattern)->first();

        if ($bankTx) {
            $account = BankAccount::find($bankTx->bank_account_id);
            if ($account) {
                if ($bankTx->type === 'credit') { // 'credit' is expense
                    $account->increment('available_balance', $bankTx->amount);
                }
            }
            $bankTx->delete();
        }

        // Step B: Reverse Payment Record
        if (strtolower($order->supplier->name) === 'cash') {
            $cashRecord = PaymentRecord::where('description', 'Cash Purchase')->where('type', 'expense')->first();
            if ($cashRecord) {
                $paidAmount = $bankTx ? $bankTx->amount : 0;
                $cashRecord->decrement('subtotal', $order->subtotal);
                $cashRecord->decrement('paid_amount', $paidAmount);
            }
        } else {
            PaymentRecord::where('source_type', Order::class)->where('source_id', $order->id)->delete();
        }

        // Step C: Reverse Inventory Stock (Decrement for purchase)
        foreach ($order->items as $item) {
            Inventory::where('id', $item->item_code)->lockForUpdate()->decrement('stock_quantity', $item->quantity);
        }
    }
    // ✅ END: REUSABLE HELPER METHOD

    public function bulkDelete(Request $request)
    {
        DB::beginTransaction();
        try {
            // Draft Deletion (unchanged)
            if ($request->filled('draft_ids')) {
                $draftIds = json_decode($request->draft_ids, true);
                if (is_array($draftIds) && !empty($draftIds)) {
                    DraftOrderItem::whereIn('draft_order_id', $draftIds)->delete();
                    DraftOrder::whereIn('id', $draftIds)->delete();
                }
            }

            // Confirmed Order Deletion
            if ($request->filled('confirmed_ids')) {
                $confirmedIds = json_decode($request->confirmed_ids, true);
                if (is_array($confirmedIds) && !empty($confirmedIds)) {
                    $ordersToDelete = Order::with('supplier', 'items')->whereIn('id', $confirmedIds)->get();

                    foreach ($ordersToDelete as $order) {
                        // ✅ MODIFIED: Use the new helper method
                        $this->reverseOrderTransactions($order);

                        // Decrement supplier's total_orders count
                        if ($order->supplier) {
                            $order->supplier->decrement('total_orders');
                        }
                    }

                    // Finally, delete the order records
                    OrderItem::whereIn('order_id', $confirmedIds)->delete();
                    Order::whereIn('id', $confirmedIds)->delete();
                }
            }

            DB::commit();
            return redirect()->back()->with('success', 'Selected records deleted and all associated data has been reversed successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Purchase bulk delete failed', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return redirect()->back()->with('error', 'Failed to delete records. An error occurred and all changes have been reverted.');
        }
    }


}


