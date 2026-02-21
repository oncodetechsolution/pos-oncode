@extends('layouts.app')

@push('styles')
    {{-- Reuse the same styles for a consistent look and feel --}}
    <link rel="stylesheet" href="{{ asset('css/billing-preview.css') }}">
    <link rel="stylesheet" href="{{ asset('css/grn-preview.css') }}">

    <link rel="stylesheet" href="{{ asset('css/print-styles.css') }}" media="print">

@endpush

@section('content')
{{-- =============================================================== --}}
{{-- 1. ON-SCREEN VIEW (WRAPPED IN A DIV)                            --}}
{{-- =============================================================== --}}
<div class="screen-only">
<div class="history-container">
    <div class="top-bar">
        <a href="{{ route('procurement.history') }}" class="back-link">
            <i class="fa fa-angle-double-left" aria-hidden="true"></i> Back to Procurement History
        </a>
         {{-- ✅ ADD: Print Button --}}
        <button class="btn print" onclick="window.print(); return false;">
            <i class="fa fa-print" aria-hidden="true"></i> Print Note
        </button>
    </div>

    <table class="grn-preview-table">
        <thead>
            <!-- Main Title -->
            <tr>
                <td colspan="3" class="grn-title-cell">Goods Return / Stock Adjustment Note</td>
            </tr>

            <!-- Header Information -->
            <tr>
                <td class="label-cell">Document No.</td>
                <td class="value-cell">{{ $goodsReturn->return_note_number }}</td>
                <td class="label-cell">Document Type</td>
            </tr>
            <tr>
                <td class="label-cell">Date</td>
                <td class="value-cell">{{ \Carbon\Carbon::parse($goodsReturn->return_date)->format('d M, Y') }}</td>
                <td rowspan="3" style="vertical-align: middle; text-align: center; font-size: 1.2rem; font-weight: 600; background-color: #F7F9FB;">
                    {{ $goodsReturn->return_type }}
                </td>
            </tr>
            <tr>
                <td class="label-cell">Original GRN</td>
                <td class="value-cell">{{ optional($goodsReturn->grn)->grn_number }}</td>
            </tr>
             <tr>
                <td class="label-cell">Supplier</td>
                <td class="value-cell">{{ optional($goodsReturn->supplier)->name }}</td>
            </tr>

            <!-- Item Table Header -->
            <tr>
                <th style="width: 5%;">S.No</th>
                <th style="width: 65%;">Item Name & Code</th>
                <th class="text-center" style="width: 30%;">Quantity Returned/Adjusted</th>
            </tr>
        </thead>

        <!-- Item Table Body -->
        <tbody>
            @foreach ($goodsReturn->items as $index => $item)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="item-name-cell">
                        <strong>{{ optional($item->inventory)->name }}</strong>
                        <span>Code: {{ optional($item->inventory)->item_code }}</span>
                    </td>
                    <td class="text-center">{{ $item->quantity_returned }}</td>
                </tr>
            @endforeach
        </tbody>

        <tfoot>
             <!-- Reason Row -->
            <tr>
                <td class="remarks-label">Reason</td>
                <td colspan="2">{{ $goodsReturn->reason }}</td>
            </tr>
            <!-- Processed By Row -->
            <tr>
                <td class="label-cell">Processed By</td>
                <td colspan="2" class="value-cell">{{ Auth::user()->name }}</td>
            </tr>
        </tfoot>
    </table>

</div>
</div>

{{-- =============================================================== --}}
{{-- 2. PRINT-ONLY VIEW (DUPLICATED & SIMPLIFIED FOR PRINTING)      --}}
{{-- =============================================================== --}}
<div class="print-only">
    @include('partials._print-header', ['title' => 'Goods Return / Stock Adjustment Note'])

    <table class="report-table">
        {{-- Header Info --}}
        <tr>
            <td class="label-cell">Document No.</td>
            <td class="value-cell">{{ $goodsReturn->return_note_number }}</td>
            <td class="label-cell">Document Type</td>
            <td class="value-cell">{{ $goodsReturn->return_type }}</td>
        </tr>
        <tr>
            <td class="label-cell">Date</td>
            <td class="value-cell">{{ \Carbon\Carbon::parse($goodsReturn->return_date)->format('d M, Y') }}</td>
            <td class="label-cell">Original GRN</td>
            <td class="value-cell">{{ optional($goodsReturn->grn)->grn_number ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td class="label-cell">Supplier</td>
            <td class="value-cell" colspan="3">{{ optional($goodsReturn->supplier)->name }}</td>
        </tr>
    </table>

    <br>

    <table class="report-table">
        <thead>
            <tr>
                <th style="width: 10%;">S.No</th>
                <th style="width: 60%;">Item Name & Code</th>
                <th class="text-center" style="width: 30%;">Quantity Returned/Adjusted</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($goodsReturn->items as $index => $item)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="item-name-cell">
                        <strong>{{ optional($item->inventory)->name }}</strong>
                        <span>Code: {{ optional($item->inventory)->item_code }}</span>
                    </td>
                    <td class="text-center">{{ $item->quantity_returned }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <br>

    <table class="report-table">
        <tr>
            <td class="remarks-label">Reason</td>
            <td>{{ $goodsReturn->reason }}</td>
        </tr>
        <tr>
            <td class="label-cell">Processed By</td>
            <td>{{ Auth::user()->name }}</td>
        </tr>
    </table>
</div>

@endsection