@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/reports.css') }}">
   <link rel="stylesheet" href="{{ asset('css/print-report.css') }}?v=1.0" media="print">
@endpush

@section('content')
<div class="screen-only">
    <div class="report-container">
        <div class="report-header">
            {{-- Use data from the $inventory object --}}
            <h1 class="report-title">{{ $inventory->item_code }} - {{ $inventory->name }}</h1>
            {{-- Add form for filtering --}}
            <form method="GET" action="{{ route('reports.stock.item', $inventory->id) }}" class="filter-bar" style="display:flex;justify-content:flex-start">
                <div class="filter-group">
                    <label for="from_date">From:</label>
                    <input type="date" id="from_date" name="from_date" value="{{ $filters['from_date'] ?? '' }}">
                </div>
                <div class="filter-group">
                    <label for="to_date">To:</label>
                    <input type="date" id="to_date" name="to_date" value="{{ $filters['to_date'] ?? '' }}">
                </div>
                <div class="filter-group">
                    <button type="submit" class="btn" style="background-color: #34495e; color: white; padding: 9px 15px; border: none; border-radius: 5px; cursor: pointer;">Filter</button>
                    {{-- START: ADDED CLEAR BUTTON --}}
                    <a href="{{ route('reports.stock.item', $inventory->id) }}" class="btn" style="background-color: #6c757d; color: white; padding: 9px 15px; border: none; border-radius: 5px; text-decoration: none; margin-left: 5px;">Clear</a>
                    {{-- END: ADDED CLEAR BUTTON --}}
                </div>
            </form>
        </div>

        <table class="report-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Action</th>
                    <th>Quantity</th>
                </tr>
            </thead>
            <tbody>
                {{-- This is the special first row for the final total --}}
                <tr class="summary-row">
                    <td colspan="2">Final Stock Qty (as of {{ $filters['to_date'] ?? 'today' }})</td>
                    <td><strong>{{ $finalStock }}</strong></td>
                </tr>

                {{-- Loop through the merged and sorted movements from the controller --}}
                @forelse ($itemMovements as $movement)
                    <tr>
                        <td>{{ \Carbon\Carbon::parse($movement['date'])->format('Y-m-d') }}</td>
                        <td>{{ $movement['action'] }}</td>
                        @php
                            $qty = $movement['qty'];
                            $qtyClass = $qty >= 0 ? 'qty-positive' : 'qty-negative';
                            $qtyPrefix = $qty > 0 && $movement['action'] !== 'Sale' ? '+' : '';
                        @endphp
                        <td class="{{ $qtyClass }}">{{ $qtyPrefix }}{{ $qty }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" style="text-align: center;">No movements found for this item in the selected period.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="report-actions">
        {{--<a href="{{ route('reports.stock.item.export', request()->query()) }}" class="action-btn csv" title="Download as CSV"><i class="fas fa-file-excel"></i></a>
        <a href="#" class="action-btn print" title="Print" onclick="window.print(); return false;"><i class="fas fa-print"></i></a>

        --}}
        <a href="{{ route('reports.stock.item.export', array_merge(['inventory' => $inventory->id], request()->query())) }}" class="action-btn csv" title="Download as CSV"><i class="fas fa-file-excel"></i></a>
        <a href="#" class="action-btn print" title="Print"><i class="fas fa-print"></i></a>

    </div>
        </div>
    {{-- =============================================================== --}}
{{-- 2. PRINT-ONLY VIEW --}}
{{-- =============================================================== --}}
<div class="print-only">
    {{-- Include the reusable print header with a dynamic title --}}
    @include('partials._print-header', ['title' => $inventory->item_code . ' - ' . $inventory->name, 'filters' => $filters])
    
    <table class="report-table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Action</th>
                <th>Quantity</th>
            </tr>
        </thead>
        <tbody>
            <tr class="summary-row">
                <td colspan="2">Final Stock Qty (as of {{ $filters['to_date'] ?? 'today' }})</td>
                <td><strong>{{ $finalStock }}</strong></td>
            </tr>
            @forelse ($itemMovements as $movement)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($movement['date'])->format('Y-m-d') }}</td>
                    <td>{{ $movement['action'] }}</td>
                    @php
                        $qty = $movement['qty'];
                        $qtyPrefix = $qty > 0 && $movement['action'] !== 'Sale' ? '+' : '';
                    @endphp
                    <td>{{ $qtyPrefix }}{{ $qty }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" style="text-align: center;">No movements found for this item in the selected period.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection