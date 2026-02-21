<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Grn;
use App\Models\GrnItem;
use App\Models\GoodsReturn;
use App\Models\Inventory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;

class GoodsReturnController extends Controller
{
    /**
     * Show the form for creating a new goods return.
     */
    public function create(Grn $grn)
    {
        // Ensure we can only return items from a finalized GRN
        if ($grn->status !== 'Finalized') {
            return redirect()->route('procurement.history')->with('error', 'Items can only be returned from a finalized GRN.');
        }

        $grn->load('items.inventory', 'purchaseOrder', 'purchaseOrder.supplier');

        return view('procurement.goods_return.create', compact('grn'));
    }

    /**
     * Store a newly created goods return in storage.
     */
    public function store(Request $request)
    {
        // ✅ Get the current tenant's ID
        $tenantId = Auth::user()->tenant_id;

        $validator = Validator::make($request->all(), [
            'grn_id' => 'required|exists:grns,id',
            // 'return_note_number' => 'required|string|unique:goods_returns,return_note_number',

            // ✅ START: THE CRITICAL FIX
            // Change the unique rule to be tenant-aware
            'return_note_number' => [
                'required',
                'string',
                Rule::unique('goods_returns')->where('tenant_id', $tenantId)
            ],
            // ✅ END: THE CRITICAL FIX

            'return_date' => 'required|date',
            'reason' => 'required|string|min:10',
             'return_type' => ['required', Rule::in(['Purchase Return', 'Stock Correction'])],
            'items' => 'required|array|min:1',
            'items.*.inventory_id' => 'required|exists:inventories,id',
            'items.*.quantity_returned' => 'required|integer|min:0',
            'items.*.max_returnable' => 'required|integer', // Hidden field for validation
        ], [
            'items.required' => 'You must return at least one item.',
        ]);

        // Custom validation logic for quantity
        $validator->after(function ($validator) use ($request) {
            foreach ($request->items as $key => $item) {
                if ((int)$item['quantity_returned'] > (int)$item['max_returnable']) {
                    $validator->errors()->add("items.{$key}.quantity_returned", 'Cannot return more items than were received.');
                }
            }
        });

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();
        $grn = Grn::with('purchaseOrder')->findOrFail($validated['grn_id']);

        try {
            DB::beginTransaction();

            // Create the main Goods Return record
            $goodsReturn = GoodsReturn::create([
                'grn_id' => $grn->id,
                'supplier_id' => $grn->purchaseOrder->supplier_id,
                'return_note_number' => $validated['return_note_number'],
                'return_date' => $validated['return_date'],
                'reason' => $validated['reason'],
                'return_type' => $validated['return_type'],
            ]);

            $itemsToReturn = [];
            $totalItemsReturned = 0;

            foreach ($validated['items'] as $item) {
                $qtyReturned = (int)$item['quantity_returned'];
                if ($qtyReturned > 0) {
                    $itemsToReturn[] = [
                        'inventory_id' => $item['inventory_id'],
                        'quantity_returned' => $qtyReturned,
                    ];
                    // CRITICAL: Decrement stock
                    Inventory::find($item['inventory_id'])->decrement('stock_quantity', $qtyReturned);
                    $totalItemsReturned += $qtyReturned;
                }
            }

            if ($totalItemsReturned === 0) {
                // If user submitted the form but entered 0 for all quantities
                return back()->withInput()->with('error', 'You must specify a quantity greater than 0 for at least one item to return.');
            }

            // Create the item records
            $goodsReturn->items()->createMany($itemsToReturn);

            // CRITICAL: Re-evaluate the original Purchase Order status
            $this->updatePoStatus($grn->purchaseOrder);

            DB::commit();

            return redirect()->route('procurement.history')->with('success', 'Goods Return Note created and stock adjusted successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Goods Return Error: ' . $e->getMessage());
            return back()->withInput()->with('error', 'Failed to create Goods Return Note. Please try again.');
        }
    }

    /**
     * Helper function to update the Purchase Order status.
     * (This is a copy of the helper in GrnController for simplicity)
     */
    private function updatePoStatus($purchaseOrder)
    {
        $isFullyComplete = true;

        foreach ($purchaseOrder->items as $poItem) {
            // Sum of received quantities from FINALIZED GRNs
            $totalReceived = GrnItem::whereHas('grn', function ($query) use ($purchaseOrder) {
                    $query->where('purchase_order_id', $purchaseOrder->id)->where('status', 'Finalized');
                })
                ->where('inventory_id', $poItem->inventory_id)
                ->sum('quantity_received');

            // Sum of returned quantities for this PO
            $totalReturned = DB::table('goods_returns')
                ->join('goods_return_items', 'goods_returns.id', '=', 'goods_return_items.goods_return_id')
                ->join('grns', 'goods_returns.grn_id', '=', 'grns.id')
                ->where('grns.purchase_order_id', $purchaseOrder->id)
                ->where('goods_return_items.inventory_id', $poItem->inventory_id)
                ->sum('goods_return_items.quantity_returned');

            $netReceived = $totalReceived - $totalReturned;

            if ($netReceived < $poItem->quantity) {
                $isFullyComplete = false;
                break;
            }
        }

        // If any items have been received, it's at least 'Partially Received'
        $hasAnyReceivals = Grn::where('purchase_order_id', $purchaseOrder->id)->where('status', 'Finalized')->exists();
        
        if ($isFullyComplete) {
            $purchaseOrder->status = 'Completed';
        } elseif ($hasAnyReceivals) {
            $purchaseOrder->status = 'Partially Received';
        } else {
            $purchaseOrder->status = 'Pending'; // Reverted back if all items were returned
        }
        
        $purchaseOrder->save();
    }

    /**
     * ✅ START: NEW SHOW METHOD
     * Display the specified goods return note.
     */
    public function show(GoodsReturn $goodsReturn)
    {
        // Security check for tenant ID
        if ($goodsReturn->tenant_id !== Auth::user()->tenant_id) {
            abort(404);
        }

        // Eager load all necessary data for the view
        $goodsReturn->load('items.inventory', 'supplier', 'grn');

        return view('procurement.goods_return.show', compact('goodsReturn'));
    }
    // ✅ END: NEW SHOW METHOD

}