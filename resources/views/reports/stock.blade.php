@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/reports.css') }}">
    <link rel="stylesheet" href="{{ asset('css/print-report.css') }}?v=1.0" media="print">
@endpush

@section('content')
<div class="screen-only">
    <div class="report-container">
        <div class="report-header">
            <h1 class="report-title">Stock Report</h1>
            {{-- Add form for filtering --}}
            <form method="GET" action="{{ route('reports.stock') }}" class="filter-bar" style="display:flex;justify-content:flex-start">
                <div class="filter-group">
                    <label for="from_date">From:</label>
                    {{-- Use old() or filters array to repopulate --}}
                    <input type="date" id="from_date" name="from_date" value="{{ $filters['from_date'] ?? '' }}">
                </div>
                <div class="filter-group">
                    <label for="to_date">To:</label>
                    <input type="date" id="to_date" name="to_date" value="{{ $filters['to_date'] ?? '' }}">
                </div>
                <div class="filter-group">
                    <button type="submit" class="btn" style="background-color: #34495e; color: white; padding: 9px 15px; border: none; border-radius: 5px; cursor: pointer;">Filter</button>
                    {{-- START: ADDED CLEAR BUTTON --}}
                    <a href="{{ route('reports.stock') }}" class="btn" style="background-color: #6c757d; color: white; padding: 9px 15px; border: none; border-radius: 5px; text-decoration: none; margin-left: 5px;">Clear</a>
                    {{-- END: ADDED CLEAR BUTTON --}}
                </div>
            </form>
        </div>

        <table class="report-table">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Name</th>
                    <th>Sold Qty</th>
                    <th>Purchase Qty</th>
                    <th>Net.Adjust</th>
                    <th>Avai.Qty</th>
                </tr>
            </thead>
            <tbody>
                {{-- Loop through the paginated data from the controller --}}
                @forelse ($stockData as $item)
                    <tr>
                        {{-- Link to the item-specific report --}}
                        <td><a href="{{ route('reports.stock.item', $item->id) }}">{{ $item->item_code }}</a></td>
                        <td>{{ $item->name }}</td>
                        {{-- Use ?? 0 as a fallback if a value is null (e.g., no sales) --}}
                        <td>{{ (int) $item->total_sold ?? 0 }}</td>
                        <td>{{ (int) $item->total_purchase ?? 0 }}</td>
                        <td>{{ (int) $item->net_adjustment ?? 0 }}</td>
                        {{-- This is the current, real-time stock from the inventories table --}}
                        <td><strong>{{ $item->stock_quantity }}</strong></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center;">No stock data found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        {{-- CORRECTED CODE - USES THE STANDARD PAGINATION VIEW --}}
        <div class="pagination-container" style="margin-top: 20px;">
            {{-- Use 'pagination::default' which points to the correct, published view --}}
            {{ $stockData->links('pagination::default') }}
        </div>

        
    </div>
</div>

    <div class="report-actions">
        {{--<a href="{{ route('reports.stock.export', request()->query()) }}" class="action-btn csv" title="Download as CSV"><i class="fas fa-file-excel"></i></a>
        <a href="#" class="action-btn print" title="Print" onclick="window.print(); return false;"><i class="fas fa-print"></i></a>
            --}}
        <a href="{{ route('reports.stock.export', request()->query()) }}" class="action-btn csv" title="Download as CSV"><i class="fas fa-file-excel"></i></a>
        <a href="#" class="action-btn print" title="Print"><i class="fas fa-print"></i></a>

    </div>

    {{-- =============================================================== --}}
{{-- 2. PRINT-ONLY VIEW (This is new and hidden on screen) --}}
{{-- =============================================================== --}}
<div class="print-only">
    {{-- Include the reusable print header --}}
   @include('partials._print-header', [
        'title' => 'Stock Report', 
        'filters' => $filters
    ])

    {{-- The table is copied here for printing --}}
    <table class="report-table">
        <thead>
            <tr>
                <th>Code</th>
                <th>Name</th>
                <th>Sold Qty</th>
                <th>Purchase Qty</th>
                <th>Net.Adjust</th>
                <th>Avai.Qty</th>
            </tr>
        </thead>
        <tbody>
            {{-- Note: This will only print the current page of data. --}}
            {{-- This is usually acceptable for reports. --}}
            @forelse ($stockData as $item)
                <tr>
                    <td>{{ $item->item_code }}</td>
                    <td>{{ $item->name }}</td>
                    <td>{{ (int) ($item->total_sold ?? 0) }}</td>
                    <td>{{ (int) ($item->total_purchase ?? 0) }}</td>
                    <td>{{ (int) ($item->net_adjustment ?? 0) }}</td>
                    <td><strong>{{ $item->stock_quantity }}</strong></td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align: center;">No stock data found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection