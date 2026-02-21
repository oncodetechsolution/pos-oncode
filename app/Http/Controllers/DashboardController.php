<?php

namespace App\Http\Controllers;
use App\Models\Invoice;
use App\Models\Inventory;
use Illuminate\Http\Request;
use App\Models\Order; // ✅ ADD: Import the Order model
use Illuminate\Support\Collection; // ✅ ADD: Import the Collection class
use App\Models\PaymentRecord; // ✅ ADD: Import the new PaymentRecord model

class DashboardController extends Controller
{
    public function index()
    {
        // Low stock products (<= 20)
        $lowStockProducts = Inventory::where('stock_quantity', '<=', 20)
            ->select('name', 'category', 'stock_quantity as quantity')
            ->get();

        // 1. Get last 3 invoices
        $recentInvoices = Invoice::with('customer')
            ->latest('created_at') // Sort by creation time
            ->take(3)
            ->get();

        // 2. Get last 3 purchase orders
        $recentPurchases = Order::with('supplier')
            ->latest('created_at') // Sort by creation time
            ->take(3)
            ->get();


        // 3. Transform and merge into a single collection
        $recentTransactions = new Collection();

        foreach ($recentInvoices as $invoice) {
            $recentTransactions->push([
                'id'       => $invoice->id,
                'type'     => 'Invoice', // For creating the correct link
                'number'   => $invoice->invoice_id,
                'party'    => $invoice->customer->name ?? 'N/A',
                'date'     => $invoice->created_at, // Use created_at for consistent sorting
                'amount'   => $invoice->subtotal,
                'status'   => 'Completed', // Sales are considered completed
                'is_income'=> true,
            ]);
        }

        foreach ($recentPurchases as $purchase) {
            $recentTransactions->push([
                'id'       => $purchase->id,
                'type'     => 'Purchase', // For creating the correct link
                'number'   => $purchase->order_id,
                'party'    => $purchase->supplier->name ?? 'N/A',
                'date'     => $purchase->created_at, // Use created_at for consistent sorting
                'amount'   => $purchase->subtotal,
                'status'   => 'Purchased', // Purchases are an expense
                'is_income'=> false,
            ]);
        }

        // 4. Sort the combined list by date, newest first
        $recentTransactions = $recentTransactions->sortByDesc('date');


        // === NEW LOGIC FOR STAT CARDS ===

        // Total Revenue: Sum of all invoice subtotals
        // $totalRevenue = Invoice::sum('subtotal');
        $totalRevenue = PaymentRecord::where('type', 'income')->sum('paid_amount');

        // Total Products: Count of all inventory items
        $totalProducts = Inventory::count();

        // Today's Orders: Count of invoices created today
        // $todaysOrders = Invoice::whereDate('billing_date', now()->toDateString())->count();
        // Today's Orders: Count of invoices AND purchases created today
        $todaysInvoices = Invoice::whereDate('created_at', now()->toDateString())->count();
        $todaysPurchases = Order::whereDate('created_at', now()->toDateString())->count();
        $todaysOrders = $todaysInvoices + $todaysPurchases; // Combined count


        // Low Stock Items: Count of items where stock <= 20
        $lowStockItems = Inventory::where('stock_quantity', '<=', 20)->count();


        // — BEGIN: Sales overview chart data (new)
        // Get monthly sales (subtotal sum) for past 12 months
        $start = now()->subMonths(11)->startOfMonth();
        $monthly = Invoice::selectRaw("DATE_FORMAT(billing_date, '%Y-%m') as ym, SUM(subtotal) as total")
            ->where('billing_date', '>=', $start)
            ->groupBy('ym')
            ->orderBy('ym')
            ->get()
            ->pluck('total', 'ym');

        // Fill missing months with zero
        $period = collect();
        for ($i = 0; $i < 12; $i++) {
            $m = $start->copy()->addMonths($i)->format('Y-m');
            $period->put($m, (float) ($monthly->get($m) ?? 0));
        }

        // Format labels: 'Jan', 'Feb', etc.
        $chartData = $period->mapWithKeys(function ($value, $ym) {
            $monthName = \Carbon\Carbon::createFromFormat('Y-m', $ym)->format('M');
            return [$monthName => $value];
        });

        // — END chart data

        return view('pages.dashboard', [
            'lowStockProducts'   => $lowStockProducts,
            'recentTransactions' => $recentTransactions,
            'totalRevenue'       => $totalRevenue,
            'totalProducts'      => $totalProducts,
            'todaysOrders'       => $todaysOrders,
            'lowStockItems'      => $lowStockItems,
            'chartData'          => $chartData->all(),
        ]);
    }

}
