@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/reports.css') }}">
<link rel="stylesheet" href="{{ asset('css/print-report.css') }}?v=1.0" media="print">
    
@endpush

@section('content')
 <div class="screen-only">
    <div class="report-container">
        <div class="report-header">
            <h1 class="report-title">Purchase Report</h1>
            <div class="filter-bar" style="justify-content: space-between; width: 100%;">
                {{-- Left-aligned filters --}}
                <div style="display: flex; align-items: center; gap: 15px;">
                    <form method="GET" action="{{ route('reports.purchase') }}" class="filter-group">
                        <input type="hidden" name="period" value="{{ $filters['period'] ?? 'individual' }}">
                        <input type="hidden" name="type" value="{{ $filters['type'] ?? 'invoice-wise' }}">
                        <label for="from_date">From:</label>
                        <input type="date" id="from_date" name="from_date" value="{{ $filters['from_date'] ?? '' }}">
                        <label for="to_date" style="margin-left: 10px;">To:</label>
                        <input type="date" id="to_date" name="to_date" value="{{ $filters['to_date'] ?? '' }}">
                        <button type="submit" class="btn" style="background-color: #34495e; color: white; padding: 9px 15px; border: none; border-radius: 5px; cursor: pointer; margin-left: 10px;">Filter</button>
                        <a href="{{ route('reports.purchase', ['period' => $filters['period'] ?? 'individual', 'type' => $filters['type'] ?? 'invoice-wise']) }}" class="btn" style="background-color: #6c757d; color: white; padding: 9px 15px; border: none; border-radius: 5px; text-decoration: none;">Clear</a>
                    </form>
                </div>

                {{-- Right-aligned filters --}}
                <div style="display: flex; align-items: center; gap: 15px;">
                    <form method="GET" action="{{ route('reports.purchase') }}" class="filter-group">
                        <input type="hidden" name="from_date" value="{{ $filters['from_date'] ?? '' }}">
                        <input type="hidden" name="to_date" value="{{ $filters['to_date'] ?? '' }}">
                        <input type="hidden" name="type" value="{{ $filters['type'] ?? 'invoice-wise' }}">
                        <label for="period">Group By:</label>
                        <select name="period" id="period" onchange="this.form.submit()">
                            <option value="individual" {{ ($filters['period'] ?? 'individual') == 'individual' ? 'selected' : '' }}>Individual</option>
                            <option value="daily" {{ ($filters['period'] ?? '') == 'daily' ? 'selected' : '' }}>Daily</option>
                            <option value="weekly" {{ ($filters['period'] ?? '') == 'weekly' ? 'selected' : '' }}>Weekly</option>
                            <option value="monthly" {{ ($filters['period'] ?? '') == 'monthly' ? 'selected' : '' }}>Monthly</option>
                        </select>
                    </form>
                    <form method="GET" action="{{ route('reports.purchase') }}" class="filter-group">
                        <input type="hidden" name="from_date" value="{{ $filters['from_date'] ?? '' }}">
                        <input type="hidden" name="to_date" value="{{ $filters['to_date'] ?? '' }}">
                        <input type="hidden" name="period" value="{{ $filters['period'] ?? 'individual' }}">
                        <label for="type">Type:</label>
                        <select name="type" id="type" onchange="this.form.submit()">
                            <option value="invoice-wise" {{ ($filters['type'] ?? 'invoice-wise') == 'invoice-wise' ? 'selected' : '' }}>Invoice Wise</option>
                            <option value="supplier-wise" {{ ($filters['type'] ?? '') == 'supplier-wise' ? 'selected' : '' }}>Supplier Wise</option>
                            <option value="item-wise" {{ ($filters['type'] ?? '') == 'item-wise' ? 'selected' : '' }}>Item Wise</option>
                        </select>
                    </form>
                </div>
            </div>
        </div>

        <table class="report-table">
            {{-- INVOICE-WISE REPORT --}}
            @if ($type === 'invoice-wise')
                <thead>
                    <tr>
                        <th>{{ $period === 'individual' ? 'Date' : 'Date Period' }}</th>
                        <th>{{ $period === 'individual' ? 'Ref. No' : 'Invoices' }}</th>
                        @if ($period === 'individual')<th>Supplier Name</th>@endif
                        <th>Amount</th>
                        <th>Cash</th>
                        <th>Credit</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="summary-row">
                        <td colspan="{{ $period === 'individual' ? 3 : 2 }}"><strong>Total Purchases</strong></td>
                        <td><strong>{{ number_format($totals['amount'], 2) }}</strong></td>
                        <td><strong>{{ number_format($totals['cash'], 2) }}</strong></td>
                        <td><strong>{{ number_format($totals['credit'], 2) }}</strong></td>
                    </tr>
                    @if ($period === 'individual' && $cashSupplierData && $cashSupplierData->amount > 0)
                        <tr style="background-color: #f0f9ff;">
                            <td>-</td>
                            <td>-</td>
                            <td>{{ $cashSupplierData->supplier_name }}</td>
                            <td>{{ number_format($cashSupplierData->amount, 2) }}</td>
                            <td>{{ number_format($cashSupplierData->cash, 2) }}</td>
                            <td>{{ number_format($cashSupplierData->credit, 2) }}</td>
                        </tr>
                    @endif
                    @forelse ($reportData as $record)
                    <tr>
                        <td class="date-period-col">{{ $period === 'individual' ? \Carbon\Carbon::parse($record->date)->format('Y-m-d') : $record->period_label }}</td>
                        <td class="description-col">{{ $period === 'individual' ? $record->ref : $record->ref }}</td>
                        @if ($period === 'individual')<td>{{ $record->supplier_name }}</td>@endif
                        <td>{{ number_format($record->amount, 2) }}</td>
                        <td>{{ number_format($record->cash, 2) }}</td>
                        <td>{{ number_format($record->credit, 2) }}</td>
                    </tr>
                    @empty
                        @if (!$cashSupplierData || $cashSupplierData->amount <= 0)
                            <tr><td colspan="6" style="text-align: center;">No purchase records found.</td></tr>
                        @endif
                    @endforelse
                </tbody>
            @elseif ($type === 'supplier-wise')
                {{-- SUPPLIER-WISE REPORT --}}
                <thead>
                    <tr>
                       <?php  /* @if ($period === 'individual')<th>Supplier ID</th>@endif
                        <th>{{ $period === 'individual' ? 'Supplier Name' : 'Date Period' }}</th>
                        @if ($period === 'individual')<th>Phone</th>@endif
                        */ ?>
                        {{-- ✅ FIX: In grouped view, the first column is now 'Date Period' --}}
                        @if ($period !== 'individual')
                            <th>Date Period</th>
                            <th>Suppliers</th>
                        @else
                            {{-- ✅ FIX: Removed Supplier ID and Phone columns for individual view --}}
                            <th>Supplier Name</th>
                        @endif
                        <th>Total Purchase Amount</th>
                        <th>Cash</th>
                        <th>Credit</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="summary-row">
                        <td colspan="{{ $period === 'individual' ? 1 : 2}}"><strong>Total Purchases</strong></td>
                        <td><strong>{{ number_format($totals['amount'], 2) }}</strong></td>
                        <td><strong>{{ number_format($totals['cash'], 2) }}</strong></td>
                        <td><strong>{{ number_format($totals['credit'], 2) }}</strong></td>
                    </tr>
                    @if ($period === 'individual' && $cashSupplierData && $cashSupplierData->amount > 0)
                        <tr style="background-color: #f0f9ff;">
                            
                            <td>{{ $cashSupplierData->name }}</td>
                            
                            <td>{{ number_format($cashSupplierData->amount, 2) }}</td>
                            <td>{{ number_format($cashSupplierData->cash, 2) }}</td>
                            <td>{{ number_format($cashSupplierData->credit, 2) }}</td>
                        </tr>
                    @endif
                    @forelse ($reportData as $record)
                    <tr>
                        <?php /* @if ($period === 'individual')<td class="date-period-col">{{ $record->supplier_id }}</td>@endif
                        <td class="{{ $period === 'individual' ? 'description-col' : 'date-period-col' }}">{{ $record->name ?? $record->period_label }}</td>
                        @if ($period === 'individual')<td>{{ $record->phone }}</td>@endif
                        */ ?>
                        {{-- ✅ FIX: Correctly display the 'period_label' for grouped views --}}
                        @if ($period !== 'individual')
                            <td class="date-period-col">{{ $record->period_label }}</td>
                            <td class="description-col">{{ $record->name }}</td>
                        @else
                            {{-- ✅ FIX: Removed ID and Phone cells --}}
                            <td class="description-col">{{ $record->name }}</td>
                        @endif
                        <td>{{ number_format($record->amount, 2) }}</td>
                        <td>{{ number_format($record->cash, 2) }}</td>
                        <td>{{ number_format($record->credit, 2) }}</td>
                    </tr>
                    @empty
                        @if (!$cashSupplierData || $cashSupplierData->amount <= 0)
                            <tr><td colspan="4" style="text-align: center;">No purchase records found.</td></tr>
                        @endif
                    @endforelse
                </tbody>
            @elseif ($type === 'item-wise')
                {{-- ITEM-WISE REPORT --}}
                <thead>
                    <tr>
                        <th>{{ $period === 'individual' ? 'Item Code' : 'Date Period' }}</th>
                        <th>Item Name</th>
                        <th>Purchased Qty</th>
                        <th>Total Amount</th>
                    </tr>
                </thead>
                <tbody>
                     <tr class="summary-row">
                        <td colspan="3"><strong>Total</strong></td>
                        <td><strong>{{ number_format($totals['amount'], 2) }}</strong></td>
                    </tr>
                    @forelse ($reportData as $record)
                    <tr>
                        <td class="date-period-col">{{ $period === 'individual' ? $record->item_code : $record->period_label }}</td>
                        <td class="description-col">{{ $record->name ?? $record->item_name }}</td>
                        <td>{{ $record->purchased_qty }}</td>
                        <td>{{ number_format($record->amount, 2) }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="4" style="text-align: center;">No purchase records found.</td></tr>
                    @endforelse
                </tbody>
            @endif
        </table>
    </div>

    <div class="report-actions">
        {{--<a href="{{ route('reports.purchase.export', request()->query()) }}" class="action-btn csv" title="Download as CSV"><i class="fas fa-file-excel"></i></a>
        <a href="#" class="action-btn print" title="Print" onclick="window.print(); return false;"><i class="fas fa-print"></i></a>
    
        --}}
        <a href="{{ route('reports.purchase.export', request()->query()) }}" class="action-btn csv" title="Download as CSV"><i class="fas fa-file-excel"></i></a>
        <a href="#" class="action-btn print" title="Print" ><i class="fas fa-print"></i></a>

    </div>
</div>

{{-- =============================================================== --}}
    {{-- 2. PRINT-ONLY VIEW --}}
    {{-- =============================================================== --}}
    <div class="print-only">
        @include('partials._print-header', ['title' => 'Purchase Report', 'filters' => $filters])
        
        <table class="report-table">
            {{-- INVOICE-WISE REPORT --}}
            @if ($type === 'invoice-wise')
                <thead>
                    <tr>
                        <th>{{ $period === 'individual' ? 'Date' : 'Date Period' }}</th>
                        <th>{{ $period === 'individual' ? 'Ref. No' : 'Invoices' }}</th>
                        @if ($period === 'individual')<th>Supplier Name</th>@endif
                        <th>Amount</th>
                        <th>Cash</th>
                        <th>Credit</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="summary-row">
                        <td colspan="{{ $period === 'individual' ? 3 : 2 }}"><strong>Total Purchases</strong></td>
                        <td><strong>{{ number_format($totals['amount'], 2) }}</strong></td>
                        <td><strong>{{ number_format($totals['cash'], 2) }}</strong></td>
                        <td><strong>{{ number_format($totals['credit'], 2) }}</strong></td>
                    </tr>
                    @if ($period === 'individual' && $cashSupplierData && $cashSupplierData->amount > 0)
                        <tr style="background-color: #f0f9ff;">
                            <td>-</td>
                            <td>-</td>
                            <td>{{ $cashSupplierData->supplier_name }}</td>
                            <td>{{ number_format($cashSupplierData->amount, 2) }}</td>
                            <td>{{ number_format($cashSupplierData->cash, 2) }}</td>
                            <td>{{ number_format($cashSupplierData->credit, 2) }}</td>
                        </tr>
                    @endif
                    @forelse ($reportData as $record)
                    <tr>
                        <td class="date-period-col">{{ $period === 'individual' ? \Carbon\Carbon::parse($record->date)->format('Y-m-d') : $record->period_label }}</td>
                        <td class="description-col">{{ $record->ref }}</td>
                        @if ($period === 'individual')<td>{{ $record->supplier_name }}</td>@endif
                        <td>{{ number_format($record->amount, 2) }}</td>
                        <td>{{ number_format($record->cash, 2) }}</td>
                        <td>{{ number_format($record->credit, 2) }}</td>
                    </tr>
                    @empty
                        @if (!$cashSupplierData || $cashSupplierData->amount <= 0)
                            <tr><td colspan="6" style="text-align: center;">No purchase records found.</td></tr>
                        @endif
                    @endforelse
                </tbody>
            @elseif ($type === 'supplier-wise')
                {{-- SUPPLIER-WISE REPORT --}}
                <thead>
                    <tr>
                        <?php /* @if ($period === 'individual')<th>Supplier ID</th>@endif
                        <th>{{ $period === 'individual' ? 'Supplier Name' : 'Date Period' }}</th>
                        @if ($period === 'individual')<th>Phone</th>@endif */ ?>
                         {{-- ✅ FIX: In grouped view, the first columns are now 'Date Period' and 'Suppliers' --}}
                        @if ($period !== 'individual')
                            <th>Date Period</th>
                            <th>Suppliers</th>
                        @else
                            {{-- ✅ FIX: Removed Supplier ID and Phone columns for individual view --}}
                            <th>Supplier Name</th>
                        @endif
                        <th>Total Purchase Amount</th>
                        <th>Cash</th>
                        <th>Credit</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="summary-row">
                        <td colspan="{{ $period === 'individual' ? 1 : 2}}"><strong>Total Purchases</strong></td>
                        <td><strong>{{ number_format($totals['amount'], 2) }}</strong></td>
                        <td><strong>{{ number_format($totals['cash'], 2) }}</strong></td>
                        <td><strong>{{ number_format($totals['credit'], 2) }}</strong></td>
                    </tr>
                    @if ($period === 'individual' && $cashSupplierData && $cashSupplierData->amount > 0)
                        <tr style="background-color: #f0f9ff;">
                            
                            <td>{{ $cashSupplierData->name }}</td>
                            
                            <td>{{ number_format($cashSupplierData->amount, 2) }}</td>
                            <td>{{ number_format($cashSupplierData->cash, 2) }}</td>
                            <td>{{ number_format($cashSupplierData->credit, 2) }}</td>
                        </tr>
                    @endif
                    @forelse ($reportData as $record)
                    <tr>
                        <?php /* @if ($period === 'individual')<td class="date-period-col">{{ $record->supplier_id }}</td>@endif
                        <td class="{{ $period === 'individual' ? 'description-col' : 'date-period-col' }}">{{ $record->name ?? $record->period_label }}</td>
                        @if ($period === 'individual')<td>{{ $record->phone }}</td>@endif */ ?>
                        {{-- ✅ FIX: Correctly display the 'period_label' and 'name' in separate columns for grouped views --}}
                        @if ($period !== 'individual')
                            <td class="date-period-col">{{ $record->period_label }}</td>
                            <td class="description-col">{{ $record->name }}</td>
                        @else
                            {{-- ✅ FIX: Removed ID and Phone cells for individual view --}}
                            <td class="description-col">{{ $record->name }}</td>
                        @endif
                        <td>{{ number_format($record->amount, 2) }}</td>
                        <td>{{ number_format($record->cash, 2) }}</td>
                        <td>{{ number_format($record->credit, 2) }}</td>
                    </tr>
                    @empty
                        @if (!$cashSupplierData || $cashSupplierData->amount <= 0)
                            <tr><td colspan="4" style="text-align: center;">No purchase records found.</td></tr>
                        @endif
                    @endforelse
                </tbody>
            @elseif ($type === 'item-wise')
                {{-- ITEM-WISE REPORT --}}
                <thead>
                    <tr>
                        <th>{{ $period === 'individual' ? 'Item Code' : 'Date Period' }}</th>
                        <th>Item Name</th>
                        <th>Purchased Qty</th>
                        <th>Total Amount</th>
                    </tr>
                </thead>
                <tbody>
                     <tr class="summary-row">
                        <td colspan="3"><strong>Total</strong></td>
                        <td><strong>{{ number_format($totals['amount'], 2) }}</strong></td>
                    </tr>
                    @forelse ($reportData as $record)
                    <tr>
                        <td class="date-period-col">{{ $period === 'individual' ? $record->item_code : $record->period_label }}</td>
                        <td class="description-col">{{ $record->name ?? $record->item_name }}</td>
                        <td>{{ $record->purchased_qty }}</td>
                        <td>{{ number_format($record->amount, 2) }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="4" style="text-align: center;">No purchase records found.</td></tr>
                    @endforelse
                </tbody>
            @endif
        </table>
    </div>
@endsection
