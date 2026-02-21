<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePurchaseOrderRequest;
use App\Http\Requests\UpdatePurchaseOrderRequest; // ✅ Import the new request
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\GrnItem;
use App\Models\Grn;
use App\Models\GoodsReturn;

class PurchaseOrderController extends Controller
{
    /**
     * Display a listing of the purchase orders.
     */
    public function index()
    {
        // Remember: HasTenantScope trait automatically filters by tenant_id
        $purchaseOrders = PurchaseOrder::with('supplier') // Eager load supplier to prevent N+1 queries
                                        ->latest() // Order by the newest first
                                        ->paginate(15, ['*'], 'po_page'); // Paginate the results

        // Fetch paginated GRNs, 20 per page
        // $grns = Grn::with('purchaseOrder') // Eager load the related PO
        //           ->latest()
        //           ->paginate(15, ['*'], 'grn_page'); // Use a custom page name


        // ✅ MODIFIED: Fetch Finalized and Draft GRNs separately
        $finalizedGrns = Grn::with('purchaseOrder')
                          ->where('status', 'Finalized')
                          ->latest()
                          ->paginate(15, ['*'], 'grn_finalized_page');

        $draftGrns = Grn::with('purchaseOrder')
                      ->where('status', 'Draft')
                      ->latest()
                      ->paginate(15, ['*'], 'grn_draft_page');

        $goodsReturns = GoodsReturn::with('supplier', 'grn') // Eager load relationships
                                  ->latest()
                                  ->paginate(15, ['*'], 'gr_page');


        // return view('procurement.history', compact('purchaseOrders', 'grns'));
        return view('procurement.history', compact('purchaseOrders', 'finalizedGrns', 'draftGrns','goodsReturns'));
    }

    public function create()
    {
        // Your existing logic for getting default supplier, currency, etc.
        $defaultSupplier = null; 
        $currencySymbol = Auth::user()->tenant->currency->symbol ?? '$';

        return view('procurement.po.create', compact('defaultSupplier', 'currencySymbol'));
    }

    public function store(StorePurchaseOrderRequest $request)
    {
        $validated = $request->validated();
        
        try {
            DB::beginTransaction();

            $totalAmount = 0;
            $itemsData = [];

            // First, calculate total and prepare item data
            foreach ($validated['items'] as $item) {
                $quantity = $item['quantity'];
                $unitPrice = $item['unit_price'];
                $tax = $item['tax'] ?? 0;
                $discount = $item['discount'] ?? 0;

                $subtotal = $quantity * $unitPrice;
                $taxAmount = $subtotal * ($tax / 100);
                $itemTotal = ($subtotal + $taxAmount) - $discount;
                $totalAmount += $itemTotal;

                $itemsData[] = [
                    'inventory_id' => $item['item_code'], // Map 'item_code' to 'inventory_id'
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'tax_percentage' => $tax,
                    'discount_amount' => $discount,
                    'total' => $itemTotal,
                ];
            }

            // Create the main Purchase Order
            $purchaseOrder = PurchaseOrder::create([
                'po_number' => $validated['po_number'],
                'order_date' => $validated['order_date'],
                'expected_date' => $validated['expected_date'],
                'supplier_id' => $validated['supplier_id'],
                'total_amount' => $totalAmount,
                'status' => 'Pending', // Default status
            ]);

            // Create the associated items
            $purchaseOrder->items()->createMany($itemsData);

            DB::commit();

            return redirect()->route('procurement.history')->with('success', 'Purchase Order created successfully!');

        } catch (\Exception $e) {
            DB::rollBack();
            // Log the error for debugging: \Log::error($e);
            return back()->withInput()->with('error', 'Failed to create Purchase Order. Please try again.');
        }
    }
    
    /**
     * Display the specified purchase order.
     */
    
    public function show(PurchaseOrder $purchaseOrder)
    {
        // ✅ START: MODIFICATION
        if ($purchaseOrder->tenant_id !== Auth::user()->tenant_id) {
            abort(404);
        }

        $purchaseOrder->load('supplier', 'items.inventory');

        // Fetch just the currency symbol
        $currencySymbol = Auth::user()->tenant->currency->symbol ?? '$';
        
        // Render the simplified Blade view
        return view('procurement.po.show', compact('purchaseOrder', 'currencySymbol'));
        // ✅ END: MODIFICATION
    }

    /**
     * Search for pending purchase orders.
     * Returns JSON for the live search dropdown.
     */
    
    /**
     * Search for PENDING purchase orders for the GRN page.
     * This is the definitive, working search method.
     */
    public function search(Request $request)
    {
        $query = $request->input('q');

        // Your HasTenantScope trait handles tenant_id automatically.
        $purchaseOrders = PurchaseOrder::with('supplier')
            ->where(function ($q) use ($query) {
                $q->where('po_number', 'LIKE', "%{$query}%")
                  ->orWhereHas('supplier', function ($subQuery) use ($query) {
                      $subQuery->where('name', 'LIKE', "%{$query}%");
                  });
            })
            ->whereIn('status', ['Pending', 'Partially Received'])
            ->take(10)
            ->get();

        return response()->json($purchaseOrders);
    }

    /**
     * Get the full details of a purchase order as JSON.
     * Used to populate the GRN form.
     */
    public function showJson(PurchaseOrder $purchaseOrder)
    {
        // This check ensures that a user from one tenant cannot access a PO from another via URL manipulation.
        // Your HasTenantScope trait handles this for lists, but it's good practice for single-item routes.
        if ($purchaseOrder->tenant_id !== Auth::user()->tenant_id) {
            abort(404);
        }
        // Eager load all necessary relationships
        $purchaseOrder->load('supplier', 'items.inventory');

        // We can format the response to exactly match what the JS expects
        $formattedData = [
            'id' => $purchaseOrder->id,
            'po_number' => $purchaseOrder->po_number,
            'supplier' => $purchaseOrder->supplier->name,
            'date' => $purchaseOrder->order_date,
            'total' => number_format($purchaseOrder->total_amount, 2),
            
            'items' => $purchaseOrder->items->map(function ($poItem) use ($purchaseOrder) {
                
                // 1. Calculate total quantity received across all FINALIZED GRNs for this item
                $totalReceived = GrnItem::whereHas('grn', function ($query) use ($purchaseOrder) {
                        $query->where('purchase_order_id', $purchaseOrder->id)
                              ->where('status', 'Finalized');
                    })
                    ->where('inventory_id', $poItem->inventory_id)
                    ->sum('quantity_received');

                // 2. Calculate total quantity returned/adjusted for this item against this PO
                $totalReturned = DB::table('goods_returns')
                    ->join('goods_return_items', 'goods_returns.id', '=', 'goods_return_items.goods_return_id')
                    ->join('grns', 'goods_returns.grn_id', '=', 'grns.id')
                    ->where('grns.purchase_order_id', $purchaseOrder->id)
                    ->where('goods_return_items.inventory_id', $poItem->inventory_id)
                    ->sum('goods_return_items.quantity_returned');

                // 3. Calculate the NET quantity that is considered received
                $netReceived = $totalReceived - $totalReturned;

                return [
                    'product_id' => $poItem->inventory_id,
                    'name' => optional($poItem->inventory)->name,
                    'ordered' => $poItem->quantity,
                    'price' => $poItem->unit_price,
                    'tax_percent' => $poItem->tax_percentage,
                    'discount' => $poItem->discount_amount,
                    'previously_received' => $netReceived, // Use the net amount
                    'outstanding' => $poItem->quantity - $netReceived, // Calculate outstanding based on net
                ];
            })
            // ✅ END: THE CRITICAL FIX

        ];

        return response()->json($formattedData);
    }

    // ✅ START: NEW METHOD TO PREPARE DATA FOR GRN CREATE PAGE
    /**
     * Show the form for creating a new GRN, with necessary data.
     */

    public function createGrn()
    {
        // The HasTenantScope trait handles tenant filtering automatically for both queries.
        $users = User::all();

        $pendingPOs = PurchaseOrder::with('supplier')
            ->whereIn('status', ['Pending', 'Partially Received'])
            ->latest()
            ->paginate(5);
        
        $currencySymbol = Auth::user()->tenant->currency->symbol ?? '$';

        return view('procurement.grn.create', compact('users', 'pendingPOs', 'currencySymbol'));
    }
    
    /**
     * Show the form for editing the specified purchase order.
     */
    public function edit(PurchaseOrder $purchaseOrder)
    {
        // Ensure the user can only edit POs from their own tenant
        if ($purchaseOrder->tenant_id !== Auth::user()->tenant_id) {
            abort(404);
        }

        // ✅ START: BACKEND VALIDATION FOR EDIT
        // Check if the PO status is 'Pending'. If not, redirect back with an error.
        if ($purchaseOrder->status !== 'Pending') {
            return redirect()->route('procurement.history')
                             ->with('error', 'This purchase order cannot be edited because it is no longer pending.');
        }
        // ✅ END: BACKEND VALIDATION FOR EDIT

        // Eager load all necessary data
        $purchaseOrder->load('supplier', 'items.inventory');
        
        $currencySymbol = Auth::user()->tenant->currency->symbol ?? '$';

        // We reuse the create view, passing the purchaseOrder data to it
        return view('procurement.po.create', [
            'purchaseOrder' => $purchaseOrder,
            'currencySymbol' => $currencySymbol,
        ]);
    }

    /**
     * Update the specified purchase order in storage.
     */
    public function update(UpdatePurchaseOrderRequest $request, PurchaseOrder $purchaseOrder)
    {
        // Ensure the user can only update POs from their own tenant
        if ($purchaseOrder->tenant_id !== Auth::user()->tenant_id) {
            abort(403, 'Unauthorized action.');
        }

        // ✅ START: BACKEND VALIDATION FOR UPDATE
        // This is a crucial security check.
        if ($purchaseOrder->status !== 'Pending') {
            return redirect()->route('procurement.history')
                             ->with('error', 'This purchase order cannot be updated because it is no longer pending.');
        }
        // ✅ END: BACKEND VALIDATION FOR UPDATE
        
        $validated = $request->validated();

        try {
            DB::beginTransaction();

            $totalAmount = 0;
            $itemsData = [];

            foreach ($validated['items'] as $item) {
                // Same calculation logic as the store method
                $quantity = $item['quantity'];
                $unitPrice = $item['unit_price'];
                $tax = $item['tax'] ?? 0;
                $discount = $item['discount'] ?? 0;
                $subtotal = $quantity * $unitPrice;
                $taxAmount = $subtotal * ($tax / 100);
                $itemTotal = ($subtotal + $taxAmount) - $discount;
                $totalAmount += $itemTotal;

                $itemsData[] = [
                    'inventory_id' => $item['item_code'],
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'tax_percentage' => $tax,
                    'discount_amount' => $discount,
                    'total' => $itemTotal,
                ];
            }

            // Update the main Purchase Order details
            $purchaseOrder->update([
                'po_number' => $validated['po_number'],
                'order_date' => $validated['order_date'],
                'expected_date' => $validated['expected_date'],
                'supplier_id' => $validated['supplier_id'],
                'total_amount' => $totalAmount,
            ]);

            // Sync the items: Delete old items and create the new ones
            $purchaseOrder->items()->delete();
            $purchaseOrder->items()->createMany($itemsData);

            DB::commit();

            return redirect()->route('procurement.history')->with('success', 'Purchase Order updated successfully!');

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('PO Update Error: ' . $e->getMessage());
            return back()->withInput()->with('error', 'Failed to update Purchase Order. Please try again.');
        }
    }

}