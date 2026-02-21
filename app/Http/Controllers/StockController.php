<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
// use App\Models\Product;
use App\Models\Inventory;
use App\Models\Supplier;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\InvoiceItem;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\StockAdjustment; // ✅ ADD: Import new model
use Illuminate\Support\Facades\Auth; // ✅ ADD: Import Auth
use Illuminate\Validation\Rule; // ✅ ADD: Import Rule for validation
use App\Models\GrnItem;
use App\Models\GoodsReturnItem;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class StockController extends Controller
{

    
    // public function index()
    // {
    //     $products = Inventory::with('supplier')->get();

    //     $totalProducts = $products->count();
    //     $inStock = $products->where('stock_quantity', '>', 20)->count();
    //     $lowStock = $products->where('stock_quantity', '<=', 20)->where('stock_quantity', '>', 0)->count();
    //     $outOfStock = $products->where('stock_quantity', '<=', 0)->count();

    //     // --- Fetch All Stock Movement Types ---

    //     // 1. Sales (No changes needed)
    //     $soldItems = InvoiceItem::with(['inventory', 'invoice.customer'])
    //         ->latest('id')->limit(50)->get() // Limit initial query for performance
    //         ->map(function ($item) {
    //             return [
    //                 'date' => optional($item->invoice)->billing_date,
    //                 'product_name' => optional($item->inventory)->name,
    //                 'action' => 'Sold',
    //                 'quantity' => '-' . $item->quantity,
    //                 'source' => optional($item->invoice)->invoice_id . ' (' . optional(optional($item->invoice)->customer)->name . ')',
    //             ];
    //         });

    //     // 2. Manual Purchases (Modified to exclude GRN-related orders)
    //     $purchasedItems = OrderItem::with(['inventory', 'order.supplier'])
    //         ->whereHas('order', function ($query) {
    //             // This is the key: only include orders that are NOT linked to a GRN
    //             $query->whereDoesntHave('grns');
    //         })
    //         ->latest('id')->limit(50)->get()
    //         ->map(function ($item) {
    //             return [
    //                 'date' => optional($item->order)->purchase_date,
    //                 'product_name' => optional($item->inventory)->name,
    //                 'action' => 'Purchased (Manual)',
    //                 'quantity' => '+' . $item->quantity,
    //                 'source' => optional($item->order)->order_id . ' (' . optional(optional($item->order)->supplier)->name . ')',
    //             ];
    //         });
            
    //     // 3. Stock Adjustments (No changes needed)
    //     $adjustments = StockAdjustment::with('inventory')
    //         ->latest()->limit(50)->get()
    //         ->map(function ($item) {
    //             $quantityPrefix = $item->type === 'increment' ? '+' : '-';
    //             $actionText = 'Adjusted (' . substr($item->type, 0, 3) . ')';
    //             return [
    //                 'date' => $item->created_at->format('Y-m-d'),
    //                 'product_name' => optional($item->inventory)->name,
    //                 'action' => $actionText,
    //                 'quantity' => $quantityPrefix . $item->quantity,
    //                 'source' => $item->reason,
    //             ];
    //         });

    //     // 4. ✅ ADDED: Goods Received Notes (GRN)
    //     $grnItems = GrnItem::with(['inventory', 'grn.purchaseOrder.supplier'])
    //         ->whereHas('grn', function ($query) {
    //             $query->where('status', 'Finalized');
    //         })
    //         ->latest('id')->limit(50)->get()
    //         ->map(function ($item) {
    //             return [
    //                 'date' => optional($item->grn)->received_date,
    //                 'product_name' => optional($item->inventory)->name,
    //                 'action' => 'Goods Received',
    //                 'quantity' => '+' . $item->quantity_received,
    //                 'source' => optional($item->grn)->grn_number . ' (' . optional(optional(optional($item->grn)->purchaseOrder)->supplier)->name . ')',
    //             ];
    //         });

    //     // 5. ✅ ADDED: Goods Return Notes
    //     $returnedItems = GoodsReturnItem::with(['inventory', 'goodsReturn.supplier'])
    //         ->latest('id')->limit(50)->get()
    //         ->map(function ($item) {
    //             return [
    //                 'date' => optional($item->goodsReturn)->return_date,
    //                 'product_name' => optional($item->inventory)->name,
    //                 'action' => 'Goods Returned',
    //                 'quantity' => '-' . $item->quantity_returned,
    //                 'source' => optional($item->goodsReturn)->return_note_number . ' (' . optional(optional($item->goodsReturn)->supplier)->name . ')',
    //             ];
    //         });

    //     // Merge all movements into a single collection, sort by date, and take the most recent ones
    //     $recentMovements = $soldItems
    //         ->merge($purchasedItems)
    //         ->merge($adjustments)
    //         ->merge($grnItems)
    //         ->merge($returnedItems)
    //         ->sortByDesc('date')
    //         ->take(15) // Show the 15 most recent movements overall
    //         ->values();

    //     return view('pages.stock-tracking', compact(
    //         'products', 
    //         'totalProducts', 
    //         'inStock', 
    //         'lowStock', 
    //         'outOfStock',
    //         'recentMovements'
    //     ));
    // }

    
    public function index(Request $request)
    {
        $products = Inventory::with('supplier')->get();

        $totalProducts = $products->count();
        $inStock = $products->where('stock_quantity', '>', 20)->count();
        $lowStock = $products->where('stock_quantity', '<=', 20)->where('stock_quantity', '>', 0)->count();
        $outOfStock = $products->where('stock_quantity', '<=', 0)->count();

        // --- Fetch All Stock Movement Types ---

        // 1. Sales (No changes needed)
        $soldItems = InvoiceItem::with(['inventory', 'invoice.customer'])
            ->latest('id')->limit(100)->get() // Limit initial query for performance
            ->map(function ($item) {
                return [
                    'date' => optional($item->invoice)->billing_date,
                    'product_name' => optional($item->inventory)->name,
                    'action' => 'Sold',
                    'quantity' => '-' . $item->quantity,
                    'source' => optional($item->invoice)->invoice_id . ' (' . optional(optional($item->invoice)->customer)->name . ')',
                ];
            });

        // 2. Manual Purchases (Modified to exclude GRN-related orders)
        $purchasedItems = OrderItem::with(['inventory', 'order.supplier'])
            ->whereHas('order', function ($query) {
                // This is the key: only include orders that are NOT linked to a GRN
                $query->whereDoesntHave('grns');
            })
            ->latest('id')->limit(100)->get()
            ->map(function ($item) {
                return [
                    'date' => optional($item->order)->purchase_date,
                    'product_name' => optional($item->inventory)->name,
                    'action' => 'Purchased (Manual)',
                    'quantity' => '+' . $item->quantity,
                    'source' => optional($item->order)->order_id . ' (' . optional(optional($item->order)->supplier)->name . ')',
                ];
            });
            
        // 3. Stock Adjustments (No changes needed)
        $adjustments = StockAdjustment::with('inventory')
            ->latest()->limit(100)->get()
            ->map(function ($item) {
                $quantityPrefix = $item->type === 'increment' ? '+' : '-';
                $actionText = 'Adjusted (' . substr($item->type, 0, 3) . ')';
                return [
                    'date' => $item->created_at->format('Y-m-d'),
                    'product_name' => optional($item->inventory)->name,
                    'action' => $actionText,
                    'quantity' => $quantityPrefix . $item->quantity,
                    'source' => $item->reason,
                ];
            });

        // 4. ✅ ADDED: Goods Received Notes (GRN)
        $grnItems = GrnItem::with(['inventory', 'grn.purchaseOrder.supplier'])
            ->whereHas('grn', function ($query) {
                $query->where('status', 'Finalized');
            })
            ->latest('id')->limit(100)->get()
            ->map(function ($item) {
                return [
                    'date' => optional($item->grn)->received_date,
                    'product_name' => optional($item->inventory)->name,
                    'action' => 'Goods Received',
                    'quantity' => '+' . $item->quantity_received,
                    'source' => optional($item->grn)->grn_number . ' (' . optional(optional(optional($item->grn)->purchaseOrder)->supplier)->name . ')',
                ];
            });

        // 5. ✅ ADDED: Goods Return Notes
        $returnedItems = GoodsReturnItem::with(['inventory', 'goodsReturn.supplier'])
            ->latest('id')->limit(100)->get()
            ->map(function ($item) {
                return [
                    'date' => optional($item->goodsReturn)->return_date,
                    'product_name' => optional($item->inventory)->name,
                    'action' => 'Goods Returned',
                    'quantity' => '-' . $item->quantity_returned,
                    'source' => optional($item->goodsReturn)->return_note_number . ' (' . optional(optional($item->goodsReturn)->supplier)->name . ')',
                ];
            });

        // Merge all movements into a single collection and sort by date
        $allMovements = $soldItems
            ->merge($purchasedItems)
            ->merge($adjustments)
            ->merge($grnItems)
            ->merge($returnedItems)
            ->sortByDesc('date');

        // ✅✅✅ PAGINATION LOGIC ✅✅✅
        $perPage = 10; // Set the number of items per page
        $currentPage = $request->input('page', 1); // Get the current page from the request, default to 1
        $currentPageItems = $allMovements->slice(($currentPage - 1) * $perPage, $perPage)->values();

        // Create a paginator instance
        $recentMovements = new LengthAwarePaginator(
            $currentPageItems,
            $allMovements->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );
        // ✅✅✅ END OF PAGINATION LOGIC ✅✅✅

        return view('pages.stock-tracking', compact(
            'products', 
            'totalProducts', 
            'inStock', 
            'lowStock', 
            'outOfStock',
            'recentMovements'
        ));
    }

    public function adjust(Request $request)
    {
        $data = $request->validate([
            'inventory_id' => [
                'required',
                Rule::exists('inventories', 'id')->where(function ($query) {
                    // This ensures the item belongs to the current tenant, leveraging HasTenantScope
                    return $query->where('tenant_id', Auth::user()->tenant_id);
                }),
            ],
            'quantity' => 'required|integer|gt:0',
            'type' => ['required', Rule::in(['increment', 'decrement'])],
            'reason' => 'required|string|max:255',
        ]);

        try {
            DB::transaction(function () use ($data) {
                $inventory = Inventory::findOrFail($data['inventory_id']);

                // Update stock quantity
                if ($data['type'] === 'increment') {
                    $inventory->increment('stock_quantity', $data['quantity']);
                } else {
                    // Optional: Check if stock would go below zero
                    if ($inventory->stock_quantity < $data['quantity']) {
                        // You can throw an exception here if you don't allow negative stock
                        throw new \Exception('Cannot decrement stock below zero.');
                    }
                    $inventory->decrement('stock_quantity', $data['quantity']);
                }

                // Create the adjustment log record
                StockAdjustment::create([
                    'inventory_id' => $data['inventory_id'],
                    'user_id' => Auth::id(),
                    'type' => $data['type'],
                    'quantity' => $data['quantity'],
                    'reason' => $data['reason'],
                ]);
            });

            return redirect()->route('stock.index')->with('success', 'Stock adjusted successfully.');

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to adjust stock: ' . $e->getMessage());
        }
    }
}
