<?php

namespace App\Http\Controllers;

use App\Models\Expenses; // <-- Add the Expense model
use App\Models\Inventory;
use App\Models\InvoiceItem;
use App\Models\OrderItem;
use App\Models\StockAdjustment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon; 
use Illuminate\Support\Facades\Auth;
use App\Models\Invoice;
use App\Models\PaymentRecord;
use App\Models\Order;
use App\Models\Supplier;
use App\Models\Customer;
use App\Models\GrnItem;
use App\Models\GoodsReturnItem;
// use Symfony\Component\HttpFoundation\StreamedResponse; // <-- IMPORTANT: Add this use statement

class ReportController extends Controller
{
    /**
     * Display the main stock report with summaries for all items.
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    // public function stock(Request $request)
    // {
    //     // Validate date inputs
    //     $request->validate([
    //         'from_date' => 'nullable|date',
    //         'to_date' => 'nullable|date|after_or_equal:from_date',
    //     ]);

    //     $fromDate = $request->input('from_date');
    //     $toDate = $request->input('to_date');

    //     $stockDataQuery = Inventory::query()
    //         // Select the base inventory fields
    //         ->select('inventories.id', 'inventories.item_code', 'inventories.name', 'inventories.stock_quantity')

    //         // Calculate Total Sold Quantity within the date range
    //         ->withSum(['invoiceItems as total_sold' => function ($query) use ($fromDate, $toDate) {
    //             $query->whereHas('invoice', function ($subQuery) use ($fromDate, $toDate) {
    //                 if ($fromDate && $toDate) {
    //                     $subQuery->whereBetween('billing_date', [$fromDate, $toDate]);
    //                 }
    //             });
    //         }], 'quantity')

    //         // Calculate Total Purchase Quantity within the date range
    //         ->withSum(['orderItems as total_purchase' => function ($query) use ($fromDate, $toDate) {
    //             $query->whereHas('order', function ($subQuery) use ($fromDate, $toDate) {
    //                 if ($fromDate && $toDate) {
    //                     $subQuery->whereBetween('purchase_date', [$fromDate, $toDate]);
    //                 }
    //             });
    //         }], 'quantity')

    //         // Calculate Net Adjustments within the date range
    //         ->withSum(['stockAdjustments as net_adjustment' => function ($query) use ($fromDate, $toDate) {
    //             if ($fromDate && $toDate) {
    //                 $query->whereBetween('created_at', [$fromDate, $toDate]);
    //             }
    //             // We use a raw select to handle increment/decrement logic
    //             $query->select(DB::raw('SUM(CASE WHEN type = "increment" THEN quantity ELSE -quantity END)'));
    //         }], 'quantity'); // The 'quantity' here is a placeholder, the raw select overrides it.

    //     // Paginate the results
    //     // $stockData = $stockDataQuery->paginate(15)->withQueryString();
    //      $stockData = $stockDataQuery->orderBy('inventories.name', 'asc')->paginate(15)->withQueryString();

    //     return view('reports.stock', [
    //         'stockData' => $stockData,
    //         'filters' => $request->only(['from_date', 'to_date']),
    //     ]);
    // }

    
    // public function stockItem(Request $request, Inventory $inventory)
    // {
    //     $request->validate([
    //         'from_date' => 'nullable|date',
    //         'to_date' => 'nullable|date|after_or_equal:from_date',
    //     ]);

    //     $fromDate = $request->input('from_date');
    //     $toDate = $request->input('to_date');
        
    //     // RELIABLE FIX: Get tenant_id from the authenticated user, not the session.
    //     $tenantId = Auth::user()->tenant_id;

    //     // --- Fetch all movements for the item ---

    //     $sales = DB::table('invoice_items')
    //         ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
    //         ->where('invoice_items.tenant_id', $tenantId) // Use the reliable tenant_id
    //         ->where('invoice_items.item_code', $inventory->id)
    //         ->when($fromDate, function ($query) use ($fromDate) {
    //             return $query->where('invoices.billing_date', '>=', $fromDate);
    //         })
    //         ->when($toDate, function ($query) use ($toDate) {
    //             return $query->where('invoices.billing_date', '<=', $toDate);
    //         })
    //         ->select('invoices.billing_date as date', 'invoice_items.quantity')
    //         ->get()
    //         ->map(fn($item) => ['date' => $item->date, 'action' => 'Sale', 'qty' => -$item->quantity]);

    //     $purchases = DB::table('order_items')
    //         ->join('orders', 'order_items.order_id', '=', 'orders.id')
    //         ->where('order_items.tenant_id', $tenantId) // Use the reliable tenant_id
    //         ->where('order_items.item_code', $inventory->id)
    //         ->when($fromDate, function ($query) use ($fromDate) {
    //             return $query->where('orders.purchase_date', '>=', $fromDate);
    //         })
    //         ->when($toDate, function ($query) use ($toDate) {
    //             return $query->where('orders.purchase_date', '<=', $toDate);
    //         })
    //         ->select('orders.purchase_date as date', 'order_items.quantity')
    //         ->get()
    //         ->map(fn($item) => ['date' => $item->date, 'action' => 'Purchase', 'qty' => $item->quantity]);

    //     // This query uses the Eloquent scope, which works correctly. No changes needed here.
    //     $adjustments = StockAdjustment::where('inventory_id', $inventory->id)
    //         ->when($fromDate, function ($q) use ($fromDate) {
    //             $q->where('created_at', '>=', $fromDate);
    //         })
    //         ->when($toDate, function ($q) use ($toDate) {
    //             $q->where('created_at', '<=', $toDate);
    //         })
    //         ->select('created_at as date', 'type', 'quantity')
    //         ->get()
    //         ->map(fn($item) => ['date' => Carbon::parse($item->date)->toDateString(), 'action' => 'Adjust', 'qty' => ($item->type === 'increment' ? $item->quantity : -$item->quantity)]);

    //     // Merge and sort all movements by date
    //     $itemMovements = collect($sales)->merge($purchases)->merge($adjustments)->sortBy('date');

    //     // --- Calculate final stock quantity based on the filter ---
    //     // These queries use Eloquent scopes and are fine.
    //     $finalStockDate = $toDate ? Carbon::parse($toDate)->endOfDay() : now();
        
    //     $totalPurchases = OrderItem::where('item_code', $inventory->id)->whereHas('order', fn($q) => $q->where('purchase_date', '<=', $finalStockDate))->sum('quantity');
    //     $totalSales = InvoiceItem::where('item_code', $inventory->id)->whereHas('invoice', fn($q) => $q->where('billing_date', '<=', $finalStockDate))->sum('quantity');
    //     $totalAdjustments = StockAdjustment::where('inventory_id', $inventory->id)->where('created_at', '<=', $finalStockDate)->sum(DB::raw('CASE WHEN type = "increment" THEN quantity ELSE -quantity END'));
        
    //     $finalStock = $totalPurchases - $totalSales + $totalAdjustments;

    //     return view('reports.stock-item', [
    //         'inventory' => $inventory,
    //         'itemMovements' => $itemMovements,
    //         'finalStock' => $finalStock,
    //         'filters' => $request->only(['from_date', 'to_date']),
    //     ]);
    // }

    /**
     * Display the main stock report with summaries for all items.
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function stock(Request $request)
    {
        $request->validate([
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date|after_or_equal:from_date',
        ]);

        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        $stockDataQuery = Inventory::query()
            ->select('inventories.id', 'inventories.item_code', 'inventories.name', 'inventories.stock_quantity')

            // Total Sold Qty (No change needed here)
            ->withSum(['invoiceItems as total_sold' => function ($query) use ($fromDate, $toDate) {
                $query->whereHas('invoice', function ($subQuery) use ($fromDate, $toDate) {
                    if ($fromDate && $toDate) {
                        $subQuery->whereBetween('billing_date', [$fromDate, $toDate]);
                    }
                });
            }], 'quantity')

            // ✅ MODIFIED: Purchase Qty now correctly reflects stock-in movements
            ->withSum(['orderItems as total_manual_purchase' => function ($query) use ($fromDate, $toDate) {
                // This now only counts MANUAL purchases (orders not linked to any GRN)
                $query->whereHas('order', function ($subQuery) use ($fromDate, $toDate) {
                    $subQuery->whereDoesntHave('grns'); // The key condition
                    if ($fromDate && $toDate) {
                        $subQuery->whereBetween('purchase_date', [$fromDate, $toDate]);
                    }
                });
            }], 'quantity')
            
            // ✅ ADDED: Sum of quantities from finalized GRNs
            ->withSum(['grnItems as total_grn_received' => function ($query) use ($fromDate, $toDate) {
                $query->whereHas('grn', function ($subQuery) use ($fromDate, $toDate) {
                    $subQuery->where('status', 'Finalized');
                    if ($fromDate && $toDate) {
                        $subQuery->whereBetween('received_date', [$fromDate, $toDate]);
                    }
                });
            }], 'quantity_received')

            // ✅ ADDED: Sum of quantities from Goods Returns
            ->withSum(['goodsReturnItems as total_returned' => function ($query) use ($fromDate, $toDate) {
                $query->whereHas('goodsReturn', function ($subQuery) use ($fromDate, $toDate) {
                    if ($fromDate && $toDate) {
                        $subQuery->whereBetween('return_date', [$fromDate, $toDate]);
                    }
                });
            }], 'quantity_returned')

            // Net Adjustments (No change needed here)
            ->withSum(['stockAdjustments as net_adjustment_raw' => function ($query) use ($fromDate, $toDate) {
                if ($fromDate && $toDate) {
                    $query->whereBetween('created_at', [$fromDate, $toDate]);
                }
                $query->select(DB::raw('SUM(CASE WHEN type = "increment" THEN quantity ELSE -quantity END)'));
            }], 'quantity'); 

        $stockData = $stockDataQuery->orderBy('inventories.name', 'asc')->paginate(15)->withQueryString();
        
        // ✅ ADDED: Process the results to combine the new sums without changing the view
        $stockData->getCollection()->transform(function ($item) {
            // The 'Purchase Qty' column is now the sum of manual purchases + GRN receipts
            $item->total_purchase = ($item->total_manual_purchase ?? 0) + ($item->total_grn_received ?? 0);
            
            // The 'Net.Adjust' column is now the sum of adjustments - returns
            $item->net_adjustment = ($item->net_adjustment_raw ?? 0) - ($item->total_returned ?? 0);

            return $item;
        });

        return view('reports.stock', [
            'stockData' => $stockData,
            'filters' => $request->only(['from_date', 'to_date']),
        ]);
    }

    public function stockItem(Request $request, Inventory $inventory)
    {
        $request->validate([
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date|after_or_equal:from_date',
        ]);

        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');
        
        $tenantId = Auth::user()->tenant_id;

        // --- Fetch all movements for the item ---

        // Sales (No change)
        $sales = DB::table('invoice_items')
            ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
            ->where('invoice_items.tenant_id', $tenantId)
            ->where('invoice_items.item_code', $inventory->id)
            ->when($fromDate, fn($q) => $q->where('invoices.billing_date', '>=', $fromDate))
            ->when($toDate, fn($q) => $q->where('invoices.billing_date', '<=', $toDate))
            ->select('invoices.billing_date as date', 'invoice_items.quantity')
            ->get()->map(fn($item) => ['date' => $item->date, 'action' => 'Sale', 'qty' => -$item->quantity]);

        // ✅ MODIFIED: This now ONLY fetches MANUAL purchases (orders not linked to a GRN)
        $purchases = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('order_items.tenant_id', $tenantId)
            ->where('order_items.item_code', $inventory->id)
            ->whereNotExists(function ($query) { // The key condition
                $query->select(DB::raw(1))
                      ->from('grn_order')
                      ->whereColumn('grn_order.order_id', 'orders.id');
            })
            ->when($fromDate, fn($q) => $q->where('orders.purchase_date', '>=', $fromDate))
            ->when($toDate, fn($q) => $q->where('orders.purchase_date', '<=', $toDate))
            ->select('orders.purchase_date as date', 'order_items.quantity')
            ->get()->map(fn($item) => ['date' => $item->date, 'action' => 'Purchase (Manual)', 'qty' => $item->quantity]);

        // Adjustments (No change)
        $adjustments = StockAdjustment::where('inventory_id', $inventory->id)
            ->when($fromDate, fn($q) => $q->where('created_at', '>=', $fromDate))
            ->when($toDate, fn($q) => $q->where('created_at', '<=', $toDate))
            ->select('created_at as date', 'type', 'quantity')
            ->get()->map(fn($item) => ['date' => Carbon::parse($item->date)->toDateString(), 'action' => 'Adjust', 'qty' => ($item->type === 'increment' ? $item->quantity : -$item->quantity)]);

        // ✅ ADDED: Fetch GRN movements
        $grns = GrnItem::where('inventory_id', $inventory->id)
            ->whereHas('grn', function ($query) use ($fromDate, $toDate) {
                $query->where('status', 'Finalized')
                      ->when($fromDate, fn($q) => $q->where('received_date', '>=', $fromDate))
                      ->when($toDate, fn($q) => $q->where('received_date', '<=', $toDate));
            })
            ->with('grn:id,grn_number,received_date')
            ->get()->map(fn($item) => ['date' => $item->grn->received_date, 'action' => 'Goods Received (' . $item->grn->grn_number . ')', 'qty' => $item->quantity_received]);
            
        // ✅ ADDED: Fetch Goods Return movements
        $returns = GoodsReturnItem::where('inventory_id', $inventory->id)
            ->whereHas('goodsReturn', function ($query) use ($fromDate, $toDate) {
                $query->when($fromDate, fn($q) => $q->where('return_date', '>=', $fromDate))
                      ->when($toDate, fn($q) => $q->where('return_date', '<=', $toDate));
            })
            ->with('goodsReturn:id,return_note_number,return_date')
            ->get()->map(fn($item) => ['date' => $item->goodsReturn->return_date, 'action' => 'Goods Return (' . $item->goodsReturn->return_note_number . ')', 'qty' => -$item->quantity_returned]);

        // ✅ MODIFIED: Merge ALL collections and sort by date
        $itemMovements = collect($sales)
            ->merge($purchases)
            ->merge($adjustments)
            ->merge($grns)
            ->merge($returns)
            ->sortBy('date');

        // --- Calculate final stock quantity (This logic must also be updated) ---
        $finalStockDate = $toDate ? Carbon::parse($toDate)->endOfDay() : now();
        
        $totalManualPurchases = OrderItem::where('item_code', $inventory->id)
            ->whereHas('order', function($q) use ($finalStockDate) {
                $q->where('purchase_date', '<=', $finalStockDate)->whereDoesntHave('grns');
            })->sum('quantity');

        $totalGrnReceived = GrnItem::where('inventory_id', $inventory->id)
            ->whereHas('grn', fn($q) => $q->where('status', 'Finalized')->where('received_date', '<=', $finalStockDate))
            ->sum('quantity_received');

        $totalReturned = GoodsReturnItem::where('inventory_id', $inventory->id)
            ->whereHas('goodsReturn', fn($q) => $q->where('return_date', '<=', $finalStockDate))
            ->sum('quantity_returned');

        $totalSales = InvoiceItem::where('item_code', $inventory->id)
            ->whereHas('invoice', fn($q) => $q->where('billing_date', '<=', $finalStockDate))
            ->sum('quantity');

        $totalAdjustments = StockAdjustment::where('inventory_id', $inventory->id)
            ->where('created_at', '<=', $finalStockDate)
            ->sum(DB::raw('CASE WHEN type = "increment" THEN quantity ELSE -quantity END'));
        
        // Final stock is the sum of all ins minus the sum of all outs
        $finalStock = ($totalManualPurchases + $totalGrnReceived + $totalAdjustments) - ($totalSales + $totalReturned);

        return view('reports.stock-item', [
            'inventory' => $inventory,
            'itemMovements' => $itemMovements,
            'finalStock' => $finalStock,
            'filters' => $request->only(['from_date', 'to_date']),
        ]);
    }

    /**
     * Display the Expense Report, with dynamic grouping.
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */

     public function expenses(Request $request)
    {
        $request->validate([
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date|after_or_equal:from_date',
            'period' => 'nullable|in:individual,daily,weekly,monthly', // Added 'individual'
        ]);

        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');
        $period = $request->input('period', 'individual'); // Default to 'individual' records

        // Base query using the Eloquent model to leverage the HasTenantScope
        $query = Expenses::query();

        // Apply date range filters if they exist
        if ($fromDate && $toDate) {
            $query->whereBetween('expense_date', [$fromDate, $toDate]);
        }

        // First, get the collection for calculating totals before grouping
        // $allMatchingRecords = $query->get();
        $allMatchingRecords = $query->orderBy('expense_date', 'asc')->get();
        
        $totals = [
            'amount' => $allMatchingRecords->sum('amount'),
            'cash' => $allMatchingRecords->where('status', 'paid')->sum('amount'),
            'credit' => $allMatchingRecords->where('status', 'pending')->sum('amount'),
        ];
        
        // Now, apply grouping based on the selected period
        if ($period !== 'individual') {
            $dateFormat = '';
            switch ($period) {
                case 'weekly':
                    $dateFormat = "CONCAT(YEAR(expense_date), ' - Week ', WEEK(expense_date, 1))";
                    break;
                case 'monthly':
                    $dateFormat = "DATE_FORMAT(expense_date, '%Y - %M')";
                    break;
                case 'daily':
                default:
                    $dateFormat = "DATE_FORMAT(expense_date, '%Y-%m-%d')";
                    break;
            }

            // $expenseRecords = $query
            $expenseRecords = Expenses::query()
                ->when($fromDate && $toDate, fn($q) => $q->whereBetween('expense_date', [$fromDate, $toDate]))
                ->select(
                    DB::raw("$dateFormat as period_label"),
                    // Use GROUP_CONCAT to collect all descriptions in a group
                    DB::raw("GROUP_CONCAT(description SEPARATOR ', ') as description"),
                    DB::raw('SUM(amount) as total_amount'),
                    DB::raw("SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END) as total_cash"),
                    DB::raw("SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END) as total_credit")
                )
                ->groupBy('period_label')
                ->orderBy('period_label', 'asc')
                ->get();
        } else {
            // If 'individual' is selected, just use the records we already fetched
            $expenseRecords = $allMatchingRecords;
        }

        return view('reports.expenses', [
            'expenseRecords' => $expenseRecords,
            'totals' => $totals,
            'period' => $period, // Pass the period to the view for conditional rendering
            'filters' => $request->only(['from_date', 'to_date', 'period']),
        ]);
    }

    //sales
    /**
     * Display the Sales Report with multiple views and filters.
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    

    private function getDateFormatSql(string $column, string $period): string
    {
        switch ($period) {
            case 'weekly':
                return "CONCAT(YEAR($column), ' - Week ', WEEK($column, 1))";
            case 'monthly':
                return "DATE_FORMAT($column, '%Y - %M')";
            case 'daily':
            default:
                return "DATE_FORMAT($column, '%Y-%m-%d')";
        }
    }

    

    public function sales(Request $request)
    {
        $request->validate([
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date|after_or_equal:from_date',
            'period' => 'nullable|in:individual,daily,weekly,monthly',
            'type' => 'nullable|in:invoice-wise,customer-wise,item-wise',
        ]);

        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');
        $period = $request->input('period', 'individual');
        $type = $request->input('type', 'invoice-wise');

        // --- Fetch Credit Sales (from payment records) ---
        $invoicedSalesQuery = PaymentRecord::query()
            ->where('type', 'income')
            ->where('source_type', 'App\Models\Invoice')
            ->whereHasMorph('source', [Invoice::class], function ($query) {
                $query->whereHas('customer', fn($subQuery) => $subQuery->where('name', '!=', 'Cash'));
            });

        // --- Fetch Cash Sales (directly from invoices) ---
        $cashSalesQuery = Invoice::query()
            ->whereHas('customer', fn ($query) => $query->where('name', 'Cash'));

        // Apply date filters
        if ($fromDate && $toDate) {
            $invoicedSalesQuery->whereBetween('payment_date', [$fromDate, $toDate]);
            $cashSalesQuery->whereBetween('billing_date', [$fromDate, $toDate]);
        }
        
        $allInvoicedSales = $invoicedSalesQuery->with('source.customer')->get();
        $allCashSales = $cashSalesQuery->get();

        // --- Calculate Grand Totals (this logic is correct) ---
        $totals = [
            'amount' => $allInvoicedSales->sum('subtotal') + $allCashSales->sum('subtotal'),
            'cash' => $allInvoicedSales->sum('paid_amount') + $allCashSales->sum('subtotal'),
            'credit' => $allInvoicedSales->sum('due_amount'),
        ];
        
        // --- Prepare data for different report types ---
        $reportData = collect();
        $cashCustomerData = (object)[
            'customer_name' => 'Cash',
            'name' => 'Cash',
            'amount' => $allCashSales->sum('subtotal'),
            'cash' => $allCashSales->sum('subtotal'),
            'credit' => 0,
        ];
        
        // ✅ FIX: Create a unified collection of ALL sales before grouping
        $allSalesUnified = collect();
        // Add credit sales with their specific structure
        foreach ($allInvoicedSales as $pr) {
            $allSalesUnified->push((object)[
                'date' => $pr->payment_date,
                'ref' => optional($pr->source)->invoice_id ?? 'N/A',
                'customer_id' => optional(optional($pr->source)->customer)->customer_id ?? 'N/A',
                'customer_name' => optional(optional($pr->source)->customer)->name ?? 'N/A',
                'phone' => optional(optional($pr->source)->customer)->phone ?? 'N/A',
                'amount' => $pr->subtotal,
                'cash' => $pr->paid_amount,
                'credit' => $pr->due_amount,
            ]);
        }
        // Add cash sales with a compatible structure
        foreach ($allCashSales as $invoice) {
            $allSalesUnified->push((object)[
                'date' => $invoice->billing_date,
                'ref' => $invoice->invoice_id ?? 'N/A',
                'customer_id' => '-',
                'customer_name' => 'Cash',
                'phone' => '-',
                'amount' => $invoice->subtotal,
                'cash' => $invoice->subtotal,
                'credit' => 0,
            ]);
        }

        // ✅ THE FIX: If the view is individual invoice-wise, filter out the cash customer records from the main list.
        if ($type === 'invoice-wise' && $period === 'individual') {
            $allSalesUnified = $allSalesUnified->where('customer_name', '!=', 'Cash');
        }

        $reportData = collect();
        switch ($type) {
            case 'customer-wise':
                $reportData = $this->buildCustomerWiseReport($allSalesUnified, $period);

                // ✅ NEW FIX: For individual customer-wise view, filter out the summarized "Cash Customer" record.
                if ($period === 'individual') {
                    $reportData = $reportData->where('name', '!=', 'Cash');
                }

                break;
            case 'item-wise':
                $reportData = $this->buildItemWiseReport($fromDate, $toDate, $period);
                break;
            case 'invoice-wise':
            default:
                $reportData = $this->buildInvoiceWiseReport($allSalesUnified, $period);
                break;
        }

        return view('reports.sales', [
            'reportData' => $reportData,
            'cashCustomerData' => $cashCustomerData, // Still useful for individual view
            'totals' => $totals,
            'type' => $type,
            'period' => $period,
            'filters' => $request->only(['from_date', 'to_date', 'period', 'type']),
        ]);
    }

    

    // ✅ FIX: This method now accepts the UNIFIED sales data
    private function buildInvoiceWiseReport($allSalesUnified, $period)
    {
        if ($period === 'individual') {
            // return $allSalesUnified; // The unified collection is already in the correct format
            return $allSalesUnified->sortBy('date')->values();
        }
        
        return $allSalesUnified->groupBy(function ($item) use ($period) {
            return $this->getFormattedDate($item->date, $period);
        })->map(function ($group, $period_label) {
            return (object)[
                'period_label' => $period_label,
                'ref' => $group->pluck('ref')->filter()->unique()->implode(', '),
                'amount' => $group->sum('amount'),
                'cash' => $group->sum('cash'),
                'credit' => $group->sum('credit'),
            ];
        })->sortBy('period_label')->values();
    }


    // ✅ FIX: This method now accepts the UNIFIED sales data and adds the date period column
    private function buildCustomerWiseReport($allSalesUnified, $period)
    {
        if ($period === 'individual') {
            // Group by customer for the individual view, summing up their totals
            return $allSalesUnified->groupBy('customer_name')->map(function ($group, $name) {
                $first = $group->first();
                return (object)[
                    'customer_id' => $first->customer_id,
                    'name' => $name,
                    'phone' => $first->phone,
                    'amount' => $group->sum('amount'),
                    'cash' => $group->sum('cash'),
                    'credit' => $group->sum('credit'),
                ];
            }) ->sortBy('name')->values();
        }

        // Group by date period for the grouped view
        return $allSalesUnified->groupBy(function ($item) use ($period) {
            return $this->getFormattedDate($item->date, $period);
        })->map(function ($group, $period_label) {
            return (object)[
                'period_label' => $period_label, // This is the missing date period
                'name' => $group->pluck('customer_name')->filter()->unique()->implode(', '),
                'amount' => $group->sum('amount'),
                'cash' => $group->sum('cash'),
                'credit' => $group->sum('credit'),
            ];
        })->sortBy('period_label')->values();
    }

    // Item-wise report logic remains largely the same
    // START: CORRECTED METHOD
    private function buildItemWiseReport($fromDate, $toDate, $period)
    {
        // Use the DB facade to build the query manually, avoiding global scope ambiguity.
        $itemQuery = DB::table('invoice_items')
            ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
            ->join('inventories', 'invoice_items.item_code', '=', 'inventories.id')
            ->where('invoice_items.tenant_id', Auth::user()->tenant_id); // Manually specify the tenant_id

        if ($fromDate && $toDate) {
            // The date filter is on the invoices table
            $itemQuery->whereBetween('invoices.billing_date', [$fromDate, $toDate]);
        }

        if ($period === 'individual') {
            return $itemQuery->select(
                'inventories.item_code', 'inventories.name',
                DB::raw('SUM(invoice_items.quantity) as sold_qty'),
                DB::raw('SUM(invoice_items.total) as amount')
            )
            ->groupBy('inventories.id', 'inventories.item_code', 'inventories.name')
            ->get();
        }
        
        // Logic for grouped periods
        $dateFormat = $this->getDateFormatSql('invoices.billing_date', $period);
        return $itemQuery->select(
                DB::raw("$dateFormat as period_label"),
                DB::raw("GROUP_CONCAT(DISTINCT inventories.name SEPARATOR ', ') as item_name"),
                DB::raw('SUM(invoice_items.quantity) as sold_qty'),
                DB::raw('SUM(invoice_items.total) as amount')
            )
            ->groupBy('period_label')->orderBy('period_label')->get();
    }
    // END: CORRECTED METHOD
    
    // Helper to format date using Carbon (for collections)
    private function getFormattedDate($date, $period): string
    {
        $carbonDate = Carbon::parse($date);
        switch ($period) {
            case 'weekly':
                return $carbonDate->year . ' - Week ' . $carbonDate->weekOfYear;
            case 'monthly':
                return $carbonDate->format('Y - F');
            case 'daily':
            default:
                return $carbonDate->format('Y-m-d');
        }
    }
    
    
    //purchase 
    
    public function purchase(Request $request)
    {
        $request->validate([
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date|after_or_equal:from_date',
            'period' => 'nullable|in:individual,daily,weekly,monthly',
            'type' => 'nullable|in:invoice-wise,supplier-wise,item-wise',
        ]);

        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');
        $period = $request->input('period', 'individual');
        $type = $request->input('type', 'invoice-wise');

        // --- Fetch Credit Purchases ---
        $invoicedPurchasesQuery = PaymentRecord::query()
            ->where('type', 'expense')
            ->where('source_type', 'App\Models\Order')
            ->whereHasMorph('source', [Order::class], function ($query) {
                $query->whereHas('supplier', fn($subQuery) => $subQuery->where('name', '!=', 'Cash'));
            });

        // --- Fetch Cash Purchases ---
        $cashPurchasesQuery = Order::query()
            ->whereHas('supplier', fn ($query) => $query->where('name', 'Cash'));

        // Apply date filters
        if ($fromDate && $toDate) {
            $invoicedPurchasesQuery->whereBetween('payment_date', [$fromDate, $toDate]);
            $cashPurchasesQuery->whereBetween('purchase_date', [$fromDate, $toDate]);
        }
        $allInvoicedPurchases = $invoicedPurchasesQuery->with('source.supplier')->get();
        $allCashPurchases = $cashPurchasesQuery->get();

        // --- Calculate Grand Totals ---
        $totals = [
            'amount' => $allInvoicedPurchases->sum('subtotal') + $allCashPurchases->sum('subtotal'),
            'cash' => $allInvoicedPurchases->sum('paid_amount') + $allCashPurchases->sum('subtotal'),
            'credit' => $allInvoicedPurchases->sum('due_amount'),
        ];
        
        $reportData = collect();
        $cashSupplierData = (object)[
            'supplier_name' => 'Cash',
            'name' => 'Cash',
            'amount' => $allCashPurchases->sum('subtotal'),
            'cash' => $allCashPurchases->sum('subtotal'),
            'credit' => 0,
        ];

        // ✅ FIX: Create a unified collection of ALL purchases before grouping
        $allPurchasesUnified = collect();
        foreach ($allInvoicedPurchases as $pr) {
            $allPurchasesUnified->push((object)[
                'date' => $pr->payment_date,
                'ref' => optional($pr->source)->order_id ?? 'N/A',
                'supplier_id' => optional(optional($pr->source)->supplier)->supplier_id ?? 'N/A',
                'supplier_name' => optional(optional($pr->source)->supplier)->name ?? 'N/A',
                'phone' => optional(optional($pr->source)->supplier)->phone ?? 'N/A',
                'amount' => $pr->subtotal,
                'cash' => $pr->paid_amount,
                'credit' => $pr->due_amount,
            ]);
        }
        foreach ($allCashPurchases as $order) {
            $allPurchasesUnified->push((object)[
                'date' => $order->purchase_date,
                'ref' => $order->order_id ?? 'N/A',
                'supplier_id' => '-',
                'supplier_name' => 'Cash',
                'phone' => '-',
                'amount' => $order->subtotal,
                'cash' => $order->subtotal,
                'credit' => 0,
            ]);
        }

        // ✅ THE FIX: If the view is individual invoice-wise, filter out the cash supplier records from the main list.
        if ($type === 'invoice-wise' && $period === 'individual') {
            $allPurchasesUnified = $allPurchasesUnified->where('supplier_name', '!=', 'Cash');
        }

        // --- Report building logic is now called with the correctly filtered data ---
        $reportData = collect();

        switch ($type) {
            case 'supplier-wise':
                $reportData = $this->buildSupplierWiseReport($allPurchasesUnified, $period);

                // ✅ NEW FIX: For individual supplier-wise view, filter out the summarized "Cash Supplier" record.
                if ($period === 'individual') {
                    $reportData = $reportData->where('name', '!=', 'Cash');
                }

                break;
            case 'item-wise':
                $reportData = $this->buildPurchaseItemWiseReport($fromDate, $toDate, $period);
                break;
            case 'invoice-wise':
            default:
                $reportData = $this->buildPurchaseInvoiceWiseReport($allPurchasesUnified, $period);
                break;
        }

        return view('reports.purchase', [
            'reportData' => $reportData,
            'cashSupplierData' => $cashSupplierData,
            'totals' => $totals,
            'type' => $type,
            'period' => $period,
            'filters' => $request->only(['from_date', 'to_date', 'period', 'type']),
        ]);
    }

     
    

    // ✅ FIX: This method now accepts the UNIFIED purchase data
    private function buildPurchaseInvoiceWiseReport($allPurchasesUnified, $period)
    {
        if ($period === 'individual') {
            return $allPurchasesUnified;
        }
        
        return $allPurchasesUnified->groupBy(fn($item) => $this->getFormattedDate($item->date, $period))
            ->map(function ($group, $period_label) {
                return (object)[
                    'period_label' => $period_label,
                    'ref' => $group->pluck('ref')->filter()->unique()->implode(', '),
                    'amount' => $group->sum('amount'),
                    'cash' => $group->sum('cash'),
                    'credit' => $group->sum('credit'),
                ];
            })->sortBy('period_label')->values();
    }

    

    // ✅ FIX: This method now accepts the UNIFIED purchase data
    private function buildSupplierWiseReport($allPurchasesUnified, $period)
    {
        if ($period === 'individual') {
            return $allPurchasesUnified->groupBy('supplier_name')->map(function ($group, $name) {
                $first = $group->first();
                return (object)[
                    'supplier_id' => $first->supplier_id,
                    'name' => $name,
                    'phone' => $first->phone,
                    'amount' => $group->sum('amount'),
                    'cash' => $group->sum('cash'),
                    'credit' => $group->sum('credit'),
                ];
            })->sortBy('name')->values();
        }

        return $allPurchasesUnified->groupBy(fn($item) => $this->getFormattedDate($item->date, $period))
            ->map(function ($group, $period_label) {
                return (object)[
                    'period_label' => $period_label,
                    'name' => $group->pluck('supplier_name')->filter()->unique()->implode(', '),
                    'amount' => $group->sum('amount'),
                    'cash' => $group->sum('cash'),
                    'credit' => $group->sum('credit'),
                ];
            })->sortBy('period_label')->values();
    }

    private function buildPurchaseItemWiseReport($fromDate, $toDate, $period)
    {
        $itemQuery = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('inventories', 'order_items.item_code', '=', 'inventories.id')
            ->where('order_items.tenant_id', Auth::user()->tenant_id);

        if ($fromDate && $toDate) {
            $itemQuery->whereBetween('orders.purchase_date', [$fromDate, $toDate]);
        }

        if ($period === 'individual') {
            return $itemQuery->select(
                'inventories.item_code', 'inventories.name',
                DB::raw('SUM(order_items.quantity) as purchased_qty'),
                DB::raw('SUM(order_items.total) as amount')
            )
            ->groupBy('inventories.id', 'inventories.item_code', 'inventories.name')
            ->get();
        }
        
        $dateFormat = $this->getDateFormatSql('orders.purchase_date', $period);
        return $itemQuery->select(
                DB::raw("$dateFormat as period_label"),
                DB::raw("GROUP_CONCAT(DISTINCT inventories.name SEPARATOR ', ') as item_name"),
                DB::raw('SUM(order_items.quantity) as purchased_qty'),
                DB::raw('SUM(order_items.total) as amount')
            )
            ->groupBy('period_label')->orderBy('period_label')->get();
    }
    
    // END: NEW PURCHASE REPORT METHODS


    /**
     * Display the Transaction Statement / Day Book report.
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function transactions(Request $request)
    {
        $request->validate([
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date|after_or_equal:from_date',
            'period' => 'nullable|in:daily,weekly,monthly',
        ]);

        $period = $request->input('period', 'daily');
        
        // Default to the current day/week/month if no dates are provided
        $fromDate = $request->input('from_date') ? Carbon::parse($request->input('from_date')) : now()->startOfDay();
        $toDate = $request->input('to_date') ? Carbon::parse($request->input('to_date')) : now()->endOfDay();
        
        if (!$request->has('from_date') && !$request->has('to_date')) {
             switch ($period) {
                case 'weekly':
                    $fromDate = now()->startOfWeek();
                    $toDate = now()->endOfWeek();
                    break;
                case 'monthly':
                    $fromDate = now()->startOfMonth();
                    $toDate = now()->endOfMonth();
                    break;
             }
        }
        
        // --- 1. Calculate the Opening Balance ---
        // This is the net balance of all transactions BEFORE the fromDate.
        $openingBalance = $this->calculateOpeningBalance($fromDate);
        
        // --- 2. Prepare Date Periods ---
        $periods = $this->generatePeriods($fromDate, $toDate, $period);
        $reportData = [];

        // --- 3. Loop Through Each Period and Calculate Data ---
        foreach ($periods as $periodLabel => $dates) {
            $periodStart = $dates['start'];
            $periodEnd = $dates['end'];

            // Get data for the 5 fixed rows
            $cashSale = $this->getCashSaleData($periodStart, $periodEnd);
            $creditSale = $this->getCreditSaleData($periodStart, $periodEnd);
            $cashPurchase = $this->getCashPurchaseData($periodStart, $periodEnd);
            $creditPurchase = $this->getCreditPurchaseData($periodStart, $periodEnd);
            $expense = $this->getExpenseData($periodStart, $periodEnd);

            // Calculate totals for the current period
            $netTotal = ($cashSale['credit'] - ($cashPurchase['debit'] + $expense['debit']));
            $closingBalance = $openingBalance + $netTotal;

            $reportData[$periodLabel] = [
                'opening_balance' => $openingBalance,
                'cash_sale' => $cashSale,
                'credit_sale' => $creditSale,
                'cash_purchase' => $cashPurchase,
                'credit_purchase' => $creditPurchase,
                'expense' => $expense,
                'closing_balance' => $closingBalance,
            ];

            // The opening balance for the next period is the closing balance of this one
            $openingBalance = $closingBalance;
        }
        
        return view('reports.transactions', [
            'reportData' => $reportData,
            'period' => $period,
            'filters' => [
                'from_date' => $fromDate->format('Y-m-d'),
                'to_date' => $toDate->format('Y-m-d'),
                'period' => $period,
            ],
        ]);
    }

    // --- Private Helper Methods for Calculations ---

    private function calculateOpeningBalance(Carbon $fromDate): float
    {
        $totalIncome = PaymentRecord::where('type', 'income')
            ->where('payment_date', '<', $fromDate)
            ->sum('paid_amount');

        $totalExpense = PaymentRecord::where('type', 'expense')
            ->where('payment_date', '<', $fromDate)
            ->sum('paid_amount');
            
        $totalOtherExpenses = Expenses::where('status', 'paid')
            ->where('expense_date', '<', $fromDate)
            ->sum('amount');

        return $totalIncome - ($totalExpense + $totalOtherExpenses);
    }

    private function generatePeriods(Carbon $start, Carbon $end, string $period): array
    {
        $periods = [];
        $current = $start->copy();

        while ($current->lte($end)) {
            if ($period === 'daily') {
                $periodLabel = $current->format('Y-m-d');
                $periods[$periodLabel] = ['start' => $current->copy()->startOfDay(), 'end' => $current->copy()->endOfDay()];
                $current->addDay();
            } elseif ($period === 'weekly') {
                $periodLabel = $current->year . ' - Week ' . $current->weekOfYear;
                $periods[$periodLabel] = ['start' => $current->copy()->startOfWeek(), 'end' => $current->copy()->endOfWeek()];
                $current->addWeek();
            } elseif ($period === 'monthly') {
                $periodLabel = $current->format('Y - F');
                $periods[$periodLabel] = ['start' => $current->copy()->startOfMonth(), 'end' => $current->copy()->endOfMonth()];
                $current->addMonth();
            }
        }
        return $periods;
    }
    
    
    private function getCashSaleData(Carbon $start, Carbon $end)
    {
        // Cash Sale = Total value of invoices where the related customer's name is 'Cash'.
        $cashCustomerSale = Invoice::whereHas('customer', function ($query) {
                $query->where('name', 'Cash');
            })
            ->whereBetween('billing_date', [$start, $end])
            ->sum('subtotal');
        
        // + Cash received from credit customers in this period.
        $namedCustomerPaid = PaymentRecord::where('type', 'income')
            ->where('source_type', 'App\Models\Invoice')
            ->where('description', '!=', 'Cash Sale') // Ensure we don't double-count
            ->whereBetween('payment_date', [$start, $end])
            ->sum('paid_amount');

        return ['dues' => 0, 'debit' => 0, 'credit' => $cashCustomerSale + $namedCustomerPaid];
    }

    private function getCreditSaleData(Carbon $start, Carbon $end)
    {
        // Credit Sale Dues = Total value of new invoices for credit customers.
        $newDues = Invoice::whereHas('customer', function ($query) {
                $query->where('name', '!=', 'Cash');
            })
            ->whereBetween('billing_date', [$start, $end])
            ->sum('subtotal');

        // The "Credit" column for Credit Sales should be 0, as no cash is received upfront.
        // The "Dues" column reflects the new debt.
        return ['dues' => $newDues, 'debit' => 0, 'credit' => 0];
    }
    
    private function getCashPurchaseData(Carbon $start, Carbon $end)
    {
        // Cash Purchase = Total value of orders where the related supplier's name is 'Cash'.
        $cashSupplierPurchase = Order::whereHas('supplier', function ($query) {
                $query->where('name', 'Cash');
            })
            ->whereBetween('purchase_date', [$start, $end])
            ->sum('subtotal');
        
        // + Cash paid to credit suppliers in this period.
        $namedSupplierPaid = PaymentRecord::where('type', 'expense')
            ->where('source_type', 'App\Models\Order')
            ->where('description', '!=', 'Cash Purchase') // Ensure we don't double-count
            ->whereBetween('payment_date', [$start, $end])
            ->sum('paid_amount');
            
        return ['dues' => 0, 'debit' => $cashSupplierPurchase + $namedSupplierPaid, 'credit' => 0];
    }

    private function getCreditPurchaseData(Carbon $start, Carbon $end)
    {
        // Credit Purchase Dues = Total value of new orders from credit suppliers.
        $newDues = Order::whereHas('supplier', function ($query) {
                $query->where('name', '!=', 'Cash');
            })
            ->whereBetween('purchase_date', [$start, $end])
            ->sum('subtotal');

        return ['dues' => -$newDues, 'debit' => 0, 'credit' => 0]; // Dues from purchase are negative
    }

    private function getExpenseData(Carbon $start, Carbon $end) {
        $query = Expenses::whereBetween('expense_date', [$start, $end]);
        
        $paid = (clone $query)->where('status', 'paid')->sum('amount');
        $pending = (clone $query)->where('status', 'pending')->sum('amount');
        
        return ['dues' => -$pending, 'debit' => $paid, 'credit' => 0];
    }


    
    

}
