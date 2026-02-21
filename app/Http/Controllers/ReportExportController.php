<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Inventory;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Order;
use App\Models\PaymentRecord;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Models\StockAdjustment;

class ReportExportController extends Controller
{
        /**
     * Handles the CSV export for the Transaction Statement.
     */
    public function exportTransactions(Request $request): StreamedResponse
    {
        $reportController = new ReportController();
        $view = $reportController->transactions($request);
        $viewData = $view->getData();
        
        $reportData = $viewData['reportData'];
        $period = $viewData['period'];
        $filters = $viewData['filters'];

        $csvData = [];
        $csvData[] = ['Transaction Statement'];
        $csvData[] = ['Date Range:', $filters['from_date'] . ' to ' . $filters['to_date']];
        $csvData[] = ['View Type:', ucfirst($period)];
        $csvData[] = [];

        $csvHeaders = ['Reference', 'Description', 'Dues', 'Debit', 'Credit'];
        
        foreach ($reportData as $periodLabel => $periodData) {
            $csvData[] = [];
            $label = ($period === 'daily') ? Carbon::parse($periodLabel)->format('l, F j, Y') : $periodLabel;
            $csvData[] = [$label];
            $csvData[] = ['', 'Opening Balance', '', '', $periodData['opening_balance']];
            $csvData[] = ['', 'Cash Sale', '', '', $periodData['cash_sale']['credit']];
            $csvData[] = ['', 'Credit Sale', $periodData['credit_sale']['dues'], '', ''];
            $csvData[] = ['', 'Cash Purchase', '', $periodData['cash_purchase']['debit'], ''];
            $csvData[] = ['', 'Credit Purchase', $periodData['credit_purchase']['dues'], '', ''];
            $csvData[] = ['', 'Expenses', $periodData['expense']['dues'], $periodData['expense']['debit'], ''];
            
            $totalDues = $periodData['credit_sale']['dues'] + $periodData['credit_purchase']['dues'] + $periodData['expense']['dues'];
            $totalDebit = $periodData['cash_purchase']['debit'] + $periodData['expense']['debit'];
            $totalCredit = $periodData['cash_sale']['credit'];
            $netTotal = $totalCredit - $totalDebit;
            
            $csvData[] = ['', 'Period Total', $totalDues, $totalDebit, $totalCredit];
            $csvData[] = ['', 'Net Total (Credit - Debit)', '', '', $netTotal];
            $csvData[] = ['', 'Closing Balance', '', '', $periodData['closing_balance']];
        }

        return $this->streamCsvResponse($csvData, $csvHeaders, 'transaction-statement.csv');
    }

    /**
     * Streams a CSV file to the browser.
     */
    private function streamCsvResponse(array $data, array $headers, string $filename): StreamedResponse
    {
        $response = new StreamedResponse(function () use ($data, $headers) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);
            foreach ($data as $row) {
                fputcsv($handle, (array) $row);
            }
            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
        return $response;
    }

   public function exportStock(Request $request): StreamedResponse
    {
        // 1. VALIDATE: Use the same validation as the report page
        $request->validate([
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date|after_or_equal:from_date',
        ]);

        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        // 2. QUERY: Use the EXACT same query logic from your ReportController@stock
        $stockDataQuery = Inventory::query()
            ->select('inventories.id', 'inventories.item_code', 'inventories.name', 'inventories.stock_quantity')
            ->withSum(['invoiceItems as total_sold' => function ($query) use ($fromDate, $toDate) {
                $query->whereHas('invoice', function ($subQuery) use ($fromDate, $toDate) {
                    if ($fromDate && $toDate) {
                        $subQuery->whereBetween('billing_date', [$fromDate, $toDate]);
                    }
                });
            }], 'quantity')
            ->withSum(['orderItems as total_purchase' => function ($query) use ($fromDate, $toDate) {
                $query->whereHas('order', function ($subQuery) use ($fromDate, $toDate) {
                    if ($fromDate && $toDate) {
                        $subQuery->whereBetween('purchase_date', [$fromDate, $toDate]);
                    }
                });
            }], 'quantity')
            ->withSum(['stockAdjustments as net_adjustment' => function ($query) use ($fromDate, $toDate) {
                if ($fromDate && $toDate) {
                    $query->whereBetween('created_at', [$fromDate, $toDate]);
                }
                $query->select(DB::raw('SUM(CASE WHEN type = "increment" THEN quantity ELSE -quantity END)'));
            }], 'quantity');

        // IMPORTANT: Use ->get() for export to fetch ALL records, not ->paginate()
        $stockData = $stockDataQuery->get();

        // 3. STREAM CSV: Prepare and stream the file
        $fileName = 'stock-report-' . now()->format('Y-m-d') . '.csv';
        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$fileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        return response()->stream(function () use ($stockData, $request) {
            $handle = fopen('php://output', 'w');

            // Add custom headers
            fputcsv($handle, ['Stock Report']);
            if ($request->filled('from_date')) {
                fputcsv($handle, ['From Date:', $request->input('from_date')]);
            }
            if ($request->filled('to_date')) {
                fputcsv($handle, ['To Date:', $request->input('to_date')]);
            }
            fputcsv($handle, []); // Blank line

            // Add table headers
            fputcsv($handle, ['Code', 'Name', 'Sold Qty', 'Purchase Qty', 'Net.Adjust', 'Avai.Qty']);

            // Add data rows
            foreach ($stockData as $item) {
                fputcsv($handle, [
                    $item->item_code,
                    $item->name,
                    (int) ($item->total_sold ?? 0),
                    (int) ($item->total_purchase ?? 0),
                    (int) ($item->net_adjustment ?? 0),
                    $item->stock_quantity,
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }

     public function exportStockItem(Request $request, Inventory $inventory): StreamedResponse
    {
        // 1. VALIDATE: Use the same validation as the report page
        $request->validate([
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date|after_or_equal:from_date',
        ]);

        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');
        $tenantId = auth()->user()->tenant_id;

        // 2. QUERY: Use the EXACT same logic from your ReportController@stockItem
        $sales = DB::table('invoice_items')
            ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
            ->where('invoice_items.tenant_id', $tenantId)
            ->where('invoice_items.item_code', $inventory->id)
            ->when($fromDate, fn($q) => $q->where('invoices.billing_date', '>=', $fromDate))
            ->when($toDate, fn($q) => $q->where('invoices.billing_date', '<=', $toDate))
            ->select('invoices.billing_date as date', 'invoice_items.quantity')
            ->get()->map(fn($item) => ['date' => $item->date, 'action' => 'Sale', 'qty' => -$item->quantity]);

        $purchases = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('order_items.tenant_id', $tenantId)
            ->where('order_items.item_code', $inventory->id)
            ->when($fromDate, fn($q) => $q->where('orders.purchase_date', '>=', $fromDate))
            ->when($toDate, fn($q) => $q->where('orders.purchase_date', '<=', $toDate))
            ->select('orders.purchase_date as date', 'order_items.quantity')
            ->get()->map(fn($item) => ['date' => $item->date, 'action' => 'Purchase', 'qty' => $item->quantity]);

        $adjustments = StockAdjustment::where('inventory_id', $inventory->id)
            ->when($fromDate, fn($q) => $q->where('created_at', '>=', $fromDate))
            ->when($toDate, fn($q) => $q->where('created_at', '<=', $toDate))
            ->select('created_at as date', 'type', 'quantity')
            ->get()->map(fn($item) => ['date' => Carbon::parse($item->date)->toDateString(), 'action' => 'Adjust', 'qty' => ($item->type === 'increment' ? $item->quantity : -$item->quantity)]);

        $itemMovements = collect($sales)->merge($purchases)->merge($adjustments)->sortBy('date');

        $finalStockDate = $toDate ? Carbon::parse($toDate)->endOfDay() : now();
        $totalPurchases = \App\Models\OrderItem::where('item_code', $inventory->id)->whereHas('order', fn($q) => $q->where('purchase_date', '<=', $finalStockDate))->sum('quantity');
        $totalSales = \App\Models\InvoiceItem::where('item_code', $inventory->id)->whereHas('invoice', fn($q) => $q->where('billing_date', '<=', $finalStockDate))->sum('quantity');
        $totalAdjustments = StockAdjustment::where('inventory_id', $inventory->id)->where('created_at', '<=', $finalStockDate)->sum(DB::raw('CASE WHEN type = "increment" THEN quantity ELSE -quantity END'));
        $finalStock = $totalPurchases - $totalSales + $totalAdjustments;
        
        // 3. STREAM CSV
        $fileName = 'stock-item-' . $inventory->item_code . '-' . now()->format('Y-m-d') . '.csv';
        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$fileName",
            // ... other headers
        ];

        return response()->stream(function () use ($inventory, $itemMovements, $finalStock, $request) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [$inventory->item_code . ' - ' . $inventory->name]);
            if ($request->filled('from_date')) fputcsv($handle, ['From Date:', $request->input('from_date')]);
            if ($request->filled('to_date')) fputcsv($handle, ['To Date:', $request->input('to_date')]);
            fputcsv($handle, []);

            fputcsv($handle, ['Date', 'Action', 'Quantity']);

            foreach ($itemMovements as $movement) {
                $qty = $movement['qty'];
                $qtyPrefix = $qty > 0 && $movement['action'] !== 'Sale' ? '+' : '';
                fputcsv($handle, [
                    Carbon::parse($movement['date'])->format('Y-m-d'),
                    $movement['action'],
                    $qtyPrefix . $qty,
                ]);
            }
            
            fputcsv($handle, []);
            fputcsv($handle, ['Final Stock Qty', '', $finalStock]);

            fclose($handle);
        }, 200, $headers);
    }

    public function exportSales(Request $request): StreamedResponse
    {
        // 1. Instantiate the main report controller to access its logic
        $reportController = new ReportController();
        
        // 2. Call the original 'sales' method to get the fully prepared view data
        $view = $reportController->sales($request);
        $data = $view->getData();

        // 3. Extract the variables we need from the view data
        $reportData = $data['reportData'];
        $cashCustomerData = $data['cashCustomerData'];
        $totals = $data['totals'];
        $filters = $data['filters'];
        $type = $filters['type'] ?? 'invoice-wise';
        $period = $filters['period'] ?? 'individual';

        // 4. Prepare the CSV Headers based on the report type
        $csvHeaders = [];
        switch ($type) {
            case 'customer-wise':
                $csvHeaders = ($period === 'individual')
                    ? ['Customer ID', 'Customer Name', 'Phone', 'Total Sale Amount', 'Cash', 'Credit']
                    : ['Date Period', 'Customers', 'Total Sale Amount', 'Cash', 'Credit'];
                break;
            case 'item-wise':
                $csvHeaders = ($period === 'individual')
                    ? ['Item Code', 'Item Name', 'Sold Qty', 'Total Amount']
                    : ['Date Period', 'Items', 'Sold Qty', 'Total Amount'];
                break;
            case 'invoice-wise':
            default:
                $csvHeaders = ($period === 'individual')
                    ? ['Date', 'Ref. No', 'Customer Name', 'Amount', 'Cash', 'Credit']
                    : ['Date Period', 'Invoices', 'Amount', 'Cash', 'Credit'];
                break;
        }

        // 5. Prepare the data rows for the CSV
        $csvData = [];
        
        // Add Title and Filter Info
        $csvData[] = ['Sales Report'];
        $csvData[] = ['Report Type:', ucwords(str_replace('-', ' ', $type))];
        $csvData[] = ['Group By:', ucfirst($period)];
        if (!empty($filters['from_date'])) {
            $csvData[] = ['Date Range:', $filters['from_date'] . ' to ' . $filters['to_date']];
        }
        $csvData[] = []; // Blank line for spacing

        // Add the main data rows
        foreach ($reportData as $record) {
            $row = [];
            switch ($type) {
                case 'customer-wise':
                    if ($period === 'individual') {
                        $row = [$record->customer_id, $record->name, $record->phone, $record->amount, $record->cash, $record->credit];
                    } else {
                        $row = [$record->period_label, $record->name, $record->amount, $record->cash, $record->credit];
                    }
                    break;
                case 'item-wise':
                    if ($period === 'individual') {
                        $row = [$record->item_code, $record->name, $record->sold_qty, $record->amount];
                    } else {
                        $row = [$record->period_label, $record->item_name, $record->sold_qty, $record->amount];
                    }
                    break;
                case 'invoice-wise':
                default:
                    if ($period === 'individual') {
                        $row = [Carbon::parse($record->date)->format('Y-m-d'), $record->ref, $record->customer_name, $record->amount, $record->cash, $record->credit];
                    } else {
                        $row = [$record->period_label, $record->ref, $record->amount, $record->cash, $record->credit];
                    }
                    break;
            }
            $csvData[] = $row;
        }

        // Add the special "Cash Customer" row if applicable
        if ($type !== 'item-wise' && $period === 'individual' && $cashCustomerData && $cashCustomerData->amount > 0) {
            $cashRow = [];
            if ($type === 'customer-wise') {
                $cashRow = ['-', $cashCustomerData->name, '-', $cashCustomerData->amount, $cashCustomerData->cash, $cashCustomerData->credit];
            } else {
                $cashRow = ['-', '-', $cashCustomerData->customer_name, $cashCustomerData->amount, $cashCustomerData->cash, $cashCustomerData->credit];
            }
            $csvData[] = $cashRow;
        }

        // Add the totals row at the end
        $csvData[] = []; // Blank line
        $totalsRow = [];
        switch ($type) {
            case 'item-wise':
                $totalsRow = ['-', 'GRAND TOTAL', '-', $totals['amount']];
                break;
            default:
                $colspan = ($period === 'individual' && $type !== 'customer-wise') ? 3 : 2;
                if ($type === 'customer-wise' && $period === 'individual') $colspan = 3;
                $totalsRow = array_merge(array_fill(0, $colspan -1, '-'), ['GRAND TOTAL', $totals['amount'], $totals['cash'], $totals['credit']]);
                break;
        }
        $csvData[] = $totalsRow;

        // 6. Stream the CSV file
        $filename = 'sales-report-' . now()->format('Y-m-d') . '.csv';
        return $this->streamCsvResponse($csvData, $csvHeaders, $filename);
    }


    public function exportPurchase(Request $request): StreamedResponse
    {
        // 1. Instantiate the main report controller to access its logic
        $reportController = new ReportController();
        
        // 2. Call the original 'purchase' method to get the fully prepared view data
        $view = $reportController->purchase($request);
        $data = $view->getData();

        // 3. Extract the variables we need from the view data
        $reportData = $data['reportData'];
        $cashSupplierData = $data['cashSupplierData'];
        $totals = $data['totals'];
        $filters = $data['filters'];
        $type = $filters['type'] ?? 'invoice-wise';
        $period = $filters['period'] ?? 'individual';

        // 4. Prepare the CSV Headers based on the report type
        $csvHeaders = [];
        switch ($type) {
            case 'supplier-wise':
                $csvHeaders = ($period === 'individual')
                    ? ['Supplier ID', 'Supplier Name', 'Phone', 'Total Purchase Amount', 'Cash', 'Credit']
                    : ['Date Period', 'Suppliers', 'Total Purchase Amount', 'Cash', 'Credit'];
                break;
            case 'item-wise':
                $csvHeaders = ($period === 'individual')
                    ? ['Item Code', 'Item Name', 'Purchased Qty', 'Total Amount']
                    : ['Date Period', 'Items', 'Purchased Qty', 'Total Amount'];
                break;
            case 'invoice-wise':
            default:
                $csvHeaders = ($period === 'individual')
                    ? ['Date', 'Ref. No', 'Supplier Name', 'Amount', 'Cash', 'Credit']
                    : ['Date Period', 'Invoices', 'Amount', 'Cash', 'Credit'];
                break;
        }

        // 5. Prepare the data rows for the CSV
        $csvData = [];
        
        // Add Title and Filter Info
        $csvData[] = ['Purchase Report'];
        $csvData[] = ['Report Type:', ucwords(str_replace('-', ' ', $type))];
        $csvData[] = ['Group By:', ucfirst($period)];
        if (!empty($filters['from_date'])) {
            $csvData[] = ['Date Range:', $filters['from_date'] . ' to ' . $filters['to_date']];
        }
        $csvData[] = [];

        // Add the main data rows
        foreach ($reportData as $record) {
            $row = [];
            switch ($type) {
                case 'supplier-wise':
                    $row = ($period === 'individual')
                        ? [$record->supplier_id, $record->name, $record->phone, $record->amount, $record->cash, $record->credit]
                        : [$record->period_label, $record->name, $record->amount, $record->cash, $record->credit];
                    break;
                case 'item-wise':
                    $row = ($period === 'individual')
                        ? [$record->item_code, $record->name, $record->purchased_qty, $record->amount]
                        : [$record->period_label, $record->item_name, $record->purchased_qty, $record->amount];
                    break;
                case 'invoice-wise':
                default:
                    $row = ($period === 'individual')
                        ? [Carbon::parse($record->date)->format('Y-m-d'), $record->ref, $record->supplier_name, $record->amount, $record->cash, $record->credit]
                        : [$record->period_label, $record->ref, $record->amount, $record->cash, $record->credit];
                    break;
            }
            $csvData[] = $row;
        }

        // Add the special "Cash Supplier" row if applicable
        if ($type !== 'item-wise' && $period === 'individual' && $cashSupplierData && $cashSupplierData->amount > 0) {
            $cashRow = ($type === 'supplier-wise')
                ? ['-', $cashSupplierData->name, '-', $cashSupplierData->amount, $cashSupplierData->cash, $cashSupplierData->credit]
                : ['-', '-', $cashSupplierData->supplier_name, $cashSupplierData->amount, $cashSupplierData->cash, $cashSupplierData->credit];
            $csvData[] = $cashRow;
        }

        // Add the totals row at the end
        $csvData[] = []; // Blank line
        $totalsRow = [];
        if ($type === 'item-wise') {
            $totalsRow = ['-', 'GRAND TOTAL', '-', $totals['amount']];
        } else {
            $colspan = ($period === 'individual' && $type !== 'supplier-wise') ? 3 : 2;
            if ($type === 'supplier-wise' && $period === 'individual') $colspan = 3;
            $totalsRow = array_merge(array_fill(0, $colspan - 1, '-'), ['GRAND TOTAL', $totals['amount'], $totals['cash'], $totals['credit']]);
        }
        $csvData[] = $totalsRow;

        // 6. Stream the CSV file
        $filename = 'purchase-report-' . now()->format('Y-m-d') . '.csv';
        return $this->streamCsvResponse($csvData, $csvHeaders, $filename);
    }

    /**
     * ✅ NEW: Handles the CSV export for the Expense Report.
     */
    public function exportExpenses(Request $request): StreamedResponse
    {
        // 1. Instantiate the main report controller to access its logic
        $reportController = new ReportController();
        
        // 2. Call the original 'expenses' method to get the fully prepared view data
        $view = $reportController->expenses($request);
        $data = $view->getData();

        // 3. Extract the variables we need
        $expenseRecords = $data['expenseRecords'];
        $totals = $data['totals'];
        $filters = $data['filters'];
        $period = $filters['period'] ?? 'individual';

        // 4. Prepare the CSV Headers
        $csvHeaders = [
            $period === 'individual' ? 'Date' : 'Date Period',
            'Description',
            'Total Amount',
            'Cash',
            'Credit',
        ];

        // 5. Prepare the data rows for the CSV
        $csvData = [];
        
        // Add Title and Filter Info
        $csvData[] = ['Expense Report'];
        $csvData[] = ['Group By:', ucfirst($period)];
        if (!empty($filters['from_date'])) {
            $csvData[] = ['Date Range:', $filters['from_date'] . ' to ' . $filters['to_date']];
        }
        $csvData[] = [];

        // Add the main data rows
        foreach ($expenseRecords as $record) {
            if ($period === 'individual') {
                $csvData[] = [
                    Carbon::parse($record->expense_date)->format('Y-m-d'),
                    $record->description,
                    $record->amount,
                    $record->status == 'paid' ? $record->amount : 0.00,
                    $record->status == 'pending' ? $record->amount : 0.00,
                ];
            } else {
                $csvData[] = [
                    $record->period_label,
                    $record->description,
                    $record->total_amount,
                    $record->total_cash,
                    $record->total_credit,
                ];
            }
        }

        // Add the totals row at the end
        $csvData[] = []; // Blank line
        $csvData[] = ['-', 'GRAND TOTAL', $totals['amount'], $totals['cash'], $totals['credit']];

        // 6. Stream the CSV file
        $filename = 'expense-report-' . now()->format('Y-m-d') . '.csv';
        return $this->streamCsvResponse($csvData, $csvHeaders, $filename);
    }

}