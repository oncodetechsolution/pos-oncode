<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Grn;
use App\Models\GrnItem; 
use App\Models\PurchaseOrder;
use App\Models\Inventory;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Models\User;
use App\Models\Supplier; // ✅ ADD: Import the Supplier model
use Illuminate\Support\Facades\Log;

class GrnController extends Controller
{
    

    /**
     * Store a newly created GRN in storage.
     * Handles both 'Draft' and 'Finalized' states.
     */
    public function store(Request $request)
    {
        $tenantId = Auth::user()->tenant_id;
        $action = $request->input('action', 'draft'); // Default to 'draft' if no action is specified

        // --- 1. VALIDATION ---
        $rules = [
            'purchase_order_id' => 'required|exists:purchase_orders,id',
            'received_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:inventories,id',
            'items.*.quantity_received' => 'required|integer|min:0',
            'items.*.comment' => 'nullable|string|max:255',
        ];

        // Add stricter rules only when finalizing
        if ($action === 'finalize') {
            $rules['grn_number'] = ['required', 'string', 'alpha_dash', Rule::unique('grns')->where('tenant_id', $tenantId)];
            $rules['received_by'] = 'required|string|max:255';
        } else {
            // For drafts, grn_number can be nullable or have a different rule
            $rules['grn_number'] = ['nullable', 'string', 'alpha_dash', Rule::unique('grns')->where('tenant_id', $tenantId)->ignore($request->id)];
            $rules['received_by'] = 'nullable|string|max:255';
        }

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();
        $purchaseOrder = PurchaseOrder::with('items')->findOrFail($validated['purchase_order_id']);

        try {
            DB::beginTransaction();

            // --- 2. CALCULATE TOTALS AND PREPARE ITEM DATA ---
            $grnTotalAmount = 0;
            $grnItemsData = [];

            foreach ($validated['items'] as $receivedItem) {
                $poItem = $purchaseOrder->items->firstWhere('inventory_id', $receivedItem['product_id']);
                if (!$poItem) continue;

                $receivedQty = (int)$receivedItem['quantity_received'];
                $itemSubtotal = $receivedQty * $poItem->unit_price;

                $itemTax = $itemSubtotal * ($poItem->tax_percentage / 100);
                // $perItemDiscount = $poItem->quantity > 0 ? ($poItem->discount_amount / $poItem->quantity) : 0;
                // ✅✅✅ START: BULLETPROOF FIX #1 ✅✅✅
                // Explicitly cast values to floats to prevent type-related errors.
                // This ensures that even if quantity is null, '0', or '', it's treated as the number 0.
                $poItemQty = (float)$poItem->quantity;
                $poItemDiscount = (float)$poItem->discount_amount;

                $perItemDiscount = $poItemQty > 0 ? ($poItemDiscount / $poItemQty) : 0;
                // ✅✅✅ END: BULLETPROOF FIX #1 ✅✅✅

                $itemDiscount = $receivedQty * $perItemDiscount;
                $itemTotal = ($itemSubtotal + $itemTax) - $itemDiscount;
                $grnTotalAmount += $itemTotal;

                $grnItemsData[] = [
                    'inventory_id' => $receivedItem['product_id'],
                    'quantity_ordered' => $poItem->quantity,
                    'quantity_received' => $receivedQty,
                    'comment' => $receivedItem['comment'],
                ];
            }

            // --- 3. CREATE GRN RECORD ---
            $grn = Grn::create([
                'purchase_order_id' => $validated['purchase_order_id'],
                'grn_number' => $validated['grn_number'] ?? 'DRAFT-' . time(), // Temporary number for draft
                'received_date' => $validated['received_date'],
                'received_by' => $validated['received_by'] ?? null,
                'checked_by' => $request->checked_by,
                'total_amount' => $grnTotalAmount,
                'notes' => $request->notes,
                'status' => $action === 'finalize' ? 'Finalized' : 'Draft',
            ]);

            $grn->items()->createMany($grnItemsData);

            // --- 4. HANDLE FINALIZE-SPECIFIC ACTIONS ---
            if ($action === 'finalize') {
                // Update stock for each item
                foreach ($grnItemsData as $item) {
                    if ($item['quantity_received'] > 0) {
                        Inventory::find($item['inventory_id'])->increment('stock_quantity', $item['quantity_received']);
                    }
                }

                // Update the Purchase Order status
                $this->updatePoStatus($purchaseOrder);
            }

            DB::commit();

            $message = $action === 'finalize'
                ? 'GRN finalized and stock updated successfully!'
                : 'GRN saved as draft successfully!';

            return redirect()->route('procurement.history')->with('success', $message);

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('GRN Store/Update Error: ' . $e->getMessage());
            return back()->withInput()->with('error', 'Failed to process GRN. Please try again.');
        }
    }

    /**
     * Show the form for editing a draft GRN.
     */
    public function edit(Grn $grn)
    {
        // Ensure we are only editing drafts
        if ($grn->status !== 'Draft') {
            return redirect()->route('procurement.history')->with('error', 'Only draft GRNs can be edited.');
        }

        $grn->load('items.inventory', 'purchaseOrder.supplier');
        $currencySymbol = Auth::user()->tenant->currency->symbol ?? '$';

        return view('procurement.grn.edit', compact('grn', 'currencySymbol'));
    }

    /**
     * Update an existing draft GRN.
     * Can be used to re-save as draft or to finalize.
     */
    public function update(Request $request, Grn $grn)
    {
        // Ensure we are only updating drafts
        if ($grn->status !== 'Draft') {
            return redirect()->route('procurement.history')->with('error', 'Only draft GRNs can be edited.');
        }

        $tenantId = Auth::user()->tenant_id;
        $action = $request->input('action', 'draft');

        // --- 1. VALIDATION ---
        $rules = [
            'purchase_order_id' => 'required|exists:purchase_orders,id',
            'received_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:inventories,id',
            'items.*.quantity_received' => 'required|integer|min:0',
            'items.*.comment' => 'nullable|string|max:255',
        ];

        if ($action === 'finalize') {
            $rules['grn_number'] = ['required', 'string', 'alpha_dash', Rule::unique('grns')->where('tenant_id', $tenantId)->ignore($grn->id)];
            $rules['received_by'] = 'required|string|max:255';
        } else {
            $rules['grn_number'] = ['required', 'string', 'alpha_dash', Rule::unique('grns')->where('tenant_id', $tenantId)->ignore($grn->id)];
            $rules['received_by'] = 'nullable|string|max:255';
        }

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();
        $purchaseOrder = PurchaseOrder::with('items')->findOrFail($validated['purchase_order_id']);

        try {
            DB::beginTransaction();

            // --- 2. CALCULATE TOTALS AND PREPARE ITEM DATA ---
            $grnTotalAmount = 0;
            $grnItemsData = [];

            foreach ($validated['items'] as $receivedItem) {
                $poItem = $purchaseOrder->items->firstWhere('inventory_id', $receivedItem['product_id']);
                if (!$poItem) continue;

                $receivedQty = (int)$receivedItem['quantity_received'];
                $itemSubtotal = $receivedQty * $poItem->unit_price;
                $itemTax = $itemSubtotal * ($poItem->tax_percentage / 100);
                // $perItemDiscount = $poItem->quantity > 0 ? ($poItem->discount_amount / $poItem->quantity) : 0;

                // ✅✅✅ START: BULLETPROOF FIX #1 (Applied here as well) ✅✅✅
                $poItemQty = (float)$poItem->quantity;
                $poItemDiscount = (float)$poItem->discount_amount;

                $perItemDiscount = $poItemQty > 0 ? ($poItemDiscount / $poItemQty) : 0;
                // ✅✅✅ END: BULLETPROOF FIX #1 ✅✅✅

                $itemDiscount = $receivedQty * $perItemDiscount;
                $itemTotal = ($itemSubtotal + $itemTax) - $itemDiscount;
                $grnTotalAmount += $itemTotal;

                $grnItemsData[] = [
                    'inventory_id' => $receivedItem['product_id'],
                    'quantity_ordered' => $poItem->quantity,
                    'quantity_received' => $receivedQty,
                    'comment' => $receivedItem['comment'],
                ];
            }

            // --- 3. UPDATE GRN RECORD ---
            $grn->update([
                'grn_number' => $validated['grn_number'],
                'received_date' => $validated['received_date'],
                'received_by' => $validated['received_by'] ?? null,
                'checked_by' => $request->checked_by,
                'total_amount' => $grnTotalAmount,
                'notes' => $request->notes,
                'status' => $action === 'finalize' ? 'Finalized' : 'Draft',
            ]);

            // Sync items (delete old, create new)
            $grn->items()->delete();
            $grn->items()->createMany($grnItemsData);

            // --- 4. HANDLE FINALIZE-SPECIFIC ACTIONS ---
            if ($action === 'finalize') {
                foreach ($grnItemsData as $item) {
                    if ($item['quantity_received'] > 0) {
                        Inventory::find($item['inventory_id'])->increment('stock_quantity', $item['quantity_received']);
                    }
                }
                $this->updatePoStatus($purchaseOrder);
            }

            DB::commit();

            $message = $action === 'finalize'
                ? 'GRN finalized and stock updated successfully!'
                : 'GRN draft updated successfully!';

            return redirect()->route('procurement.history')->with('success', $message);

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('GRN Update Error: ' . $e->getMessage());
            return back()->withInput()->with('error', 'Failed to update GRN. Please try again.');
        }
    }

    /**
     * Helper function to update the Purchase Order status based on all its GRNs.
     */
    private function updatePoStatus(PurchaseOrder $purchaseOrder)
    {
        $isFullyComplete = true;

        foreach ($purchaseOrder->items as $poItem) {
            $totalReceivedForItem = GrnItem::whereHas('grn', function ($query) use ($purchaseOrder) {
                    $query->where('purchase_order_id', $purchaseOrder->id)
                          ->where('status', 'Finalized'); // Only count finalized GRNs
                })
                ->where('inventory_id', $poItem->inventory_id)
                ->sum('quantity_received');

            if ($totalReceivedForItem < $poItem->quantity) {
                $isFullyComplete = false;
                break;
            }
        }

        $purchaseOrder->status = $isFullyComplete ? 'Completed' : 'Partially Received';
        $purchaseOrder->save();
    }

    /**
     * ✅ START: NEW METHOD
     * Display the specified GRN.
     */
    public function show(Grn $grn)
    {
        // The HasTenantScope trait already secures this, but an explicit check is good practice.
        if ($grn->tenant_id !== Auth::user()->tenant_id) {
            abort(404);
        }

        // Eager load all necessary relationships to prevent N+1 query issues
        // $grn->load('items.inventory', 'purchaseOrder.supplier');

        // ✅ MODIFIED: Eager load purchaseOrder.items to get pricing info
        $grn->load('items.inventory', 'purchaseOrder.supplier', 'purchaseOrder.items');

        // Fetch currency symbol for the view
        $currencySymbol = Auth::user()->tenant->currency->symbol ?? '$';

        return view('procurement.grn.show', compact('grn', 'currencySymbol'));
    }

    /**
     * ✅ ADD: Search for finalized GRNs that can be invoiced.
     */
    public function searchForInvoice(Request $request)
    {
        $request->validate([
            'q' => 'required|string',
            'supplier_id' => 'required|exists:suppliers,id',
        ]);

        $query = $request->input('q');
        $supplierId = $request->input('supplier_id');

        // Search for GRNs that:
        // 1. Are Finalized
        // 2. Belong to the selected supplier
        // 3. Match the search query
        // 4. Have NOT been linked to a purchase invoice yet
        $grns = Grn::where('status', 'Finalized')
            ->whereHas('purchaseOrder', function ($q) use ($supplierId) {
                $q->where('supplier_id', $supplierId);
            })
            ->where('grn_number', 'LIKE', "%{$query}%")
            ->whereDoesntHave('purchaseInvoices') // Critical check!
            ->with('items.inventory', 'purchaseOrder.items','purchaseOrder.supplier') // Eager load data needed by the frontend
            ->take(10)
            ->get();
            
        return response()->json($grns);
    }
    
    
    /**
     * ✅ THIS IS THE FINAL, DEFINITIVE, CORRECTED METHOD
     * Fetches all finalized, uninvoiced GRNs for a specific supplier,
     * while defensively checking for data integrity to prevent server errors.
     *
     * @param  \App\Models\Supplier  $supplier
     * @return \Illuminate\Http\JsonResponse
     */
    // public function getForSupplier(Supplier $supplier)
    // {
    //     try {
    //         $grns = Grn::where('status', 'Finalized')
    //             ->whereDoesntHave('purchaseInvoices')

    //             // ✅✅✅ THE CRITICAL FIX IS HERE ✅✅✅
    //             // This ensures three things at once:
    //             // 1. The related Purchase Order must exist.
    //             // 2. That Purchase Order must belong to the correct supplier.
    //             // 3. That Purchase Order MUST have at least one item in the purchase_order_items table.
    //             ->whereHas('purchaseOrder.items', function ($poQuery) use ($supplier) {
    //                 $poQuery->where('supplier_id', $supplier->id);
    //             })

    //             // This second check is still good practice for overall data health.
    //             // It ensures the GRN's own items point to valid inventory.
    //             ->whereHas('items.inventory')

    //             // Now that we have a "clean" list of GRNs, we can safely eager load.
    //             ->with([
    //                 'items.inventory',
    //                 'purchaseOrder.items',
    //                 'purchaseOrder.supplier'
    //             ])
    //             ->orderBy('grn_number', 'asc')
    //             ->get();

    //         return response()->json($grns);

    //     } catch (\Exception $e) {
    //         // This fallback ensures you never get a raw 500 error page.
    //         Log::error('Error fetching GRNs for supplier ID ' . $supplier->id . ': ' . $e->getMessage());
            
    //         // Return an empty array with a 500 status code.
    //         return response()->json(['error' => 'An internal error occurred while fetching GRNs.'], 500);
    //     }
    // }

    /**
     * ✅✅✅ START: BULLETPROOF FIX #2 ✅✅✅
     * This is the definitive, resilient method to fetch GRNs for the dropdown.
     * It handles any past or future data integrity issues gracefully.
     */
    public function getForSupplier(Supplier $supplier)
    {
        try {
            $grns = Grn::where('status', 'Finalized')
                ->whereDoesntHave('purchaseInvoices')
                // This complex `whereHas` ensures that the entire chain of data
                // required by the frontend is present before a GRN is included.
                ->whereHas('purchaseOrder.items.inventory')
                ->whereHas('purchaseOrder', function ($poQuery) use ($supplier) {
                    $poQuery->where('supplier_id', $supplier->id);
                })
                ->with([
                    'items.inventory',
                    'purchaseOrder.items',
                    'purchaseOrder.supplier'
                ])
                ->orderBy('grn_number', 'asc')
                ->get();

            return response()->json($grns);

        } catch (\Exception $e) {
            // This fallback prevents the 500 error from reaching the browser.
            Log::error('Critical error in getForSupplier for supplier ID ' . $supplier->id . ': ' . $e->getMessage());
            return response()->json(['error' => 'An internal server error occurred.'], 500);
        }
    }
}
