@extends('layouts.app')

@push('styles')
    {{-- This single CSS file contains all the necessary styles --}}
    <link rel="stylesheet" href="{{ asset('css/billing-preview.css') }}">
    <link rel="stylesheet" href="{{ asset('css/grn-preview.css') }}">

    <link rel="stylesheet" href="{{ asset('css/print-grn.css') }}" media="print">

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
            <i class="fa fa-print" aria-hidden="true"></i> Print GRN
        </button>
    </div>

    <table class="grn-preview-table">
        {{-- ✅ THE FIX: All header content is now correctly placed within a single <thead> tag --}}
        <thead>
            <!-- Main Title -->
            <tr>
                <td colspan="7" class="grn-title-cell">Goods Received Note</td>
            </tr>

            <!-- Header Information -->
            <tr>
                <td class="label-cell">Supplier Name</td>
                <td class="value-cell">{{ optional(optional($grn->purchaseOrder)->supplier)->name }}</td>
                <td class="label-cell">Received Date</td>
                <td colspan="4" class="value-cell">{{ \Carbon\Carbon::parse($grn->received_date)->format('d M, Y') }}</td>
            </tr>
            <tr>
                <td class="label-cell">GRN No.</td>
                <td class="value-cell">{{ $grn->grn_number }}</td>
                <td class="label-cell">PO No.</td>
                <td colspan="4" class="value-cell">{{ optional($grn->purchaseOrder)->po_number }}</td>
            </tr>

            <!-- Item Table Header (Now correctly positioned) -->
            <tr>
                <th style="width: 5%;">S.No</th>
                <th style="width: 30%;">Item Name & Code</th>
                <th class="text-center" style="width: 10%;">Ordered Qty</th>
                <th class="text-center" style="width: 10%;">Received Qty</th>
                <th class="text-right" style="width: 10%;">Price</th>
                <th class="text-right" style="width: 15%;">Total</th>
                <th style="width: 20%;">Comments</th>
            </tr>
        </thead>

        <!-- Item Table Body -->
        <tbody>
            @php
                $totalOrdered = 0;
                $totalReceived = 0;
                $grandTotal = 0;
            @endphp
            @foreach ($grn->items as $index => $item)
                @php
                    // Find the corresponding PO item to get the unit price
                    $poItem = optional($grn->purchaseOrder)->items->firstWhere('inventory_id', $item->inventory_id);
                    $unitPrice = optional($poItem)->unit_price ?? 0;
                    $itemTotal = $item->quantity_received * $unitPrice;

                    // Increment totals
                    $totalOrdered += $item->quantity_ordered;
                    $totalReceived += $item->quantity_received;
                    $grandTotal += $itemTotal;
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="item-name-cell">
                        <strong>{{ optional($item->inventory)->name }}</strong>
                        <span>Code: {{ optional($item->inventory)->item_code }}</span>
                    </td>
                    <td class="text-center">{{ $item->quantity_ordered }}</td>
                    <td class="text-center">{{ $item->quantity_received }}</td>
                    <td class="text-right">{{ $currencySymbol }} {{ number_format($unitPrice, 2) }}</td>
                    <td class="text-right">{{ $currencySymbol }} {{ number_format($itemTotal, 2) }}</td>
                    <td>{{ $item->comment ?? '-' }}</td>
                </tr>
            @endforeach
        </tbody>

        {{-- ✅ THE FIX: All footer content is now correctly placed within a <tfoot> tag --}}
        <tfoot>
            <!-- Totals Row -->
            <tr class="total-row">
                <td colspan="2" class="text-right"><strong>Total</strong></td>
                <td class="text-center"><strong>{{ $totalOrdered }}</strong></td>
                <td class="text-center"><strong>{{ $totalReceived }}</strong></td>
                <td></td> {{-- Empty cell for Price column --}}
                <td class="text-right"><strong>{{ $currencySymbol }} {{ number_format($grandTotal, 2) }}</strong></td>
                <td></td> {{-- Empty cell for Comments column --}}
            </tr>

            <!-- Remarks Row -->
            <tr>
                <td class="remarks-label">Remarks</td>
                <td colspan="6">{{ $grn->notes ?? 'No remarks provided.' }}</td>
            </tr>

            <!-- Footer Information (Signatures) -->
            <tr>
                <td class="label-cell">Received By</td>
                <td class="value-cell">{{ $grn->received_by }}</td>
                <td class="label-cell">Checked By</td>
                <td colspan="4" class="value-cell">{{ $grn->checked_by ?? 'N/A' }}</td>
            </tr>
        </tfoot>
    </table>

</div>
</div>

{{-- =============================================================== --}}
{{-- 2. PRINT-ONLY VIEW (DUPLICATED & SIMPLIFIED FOR PRINTING)      --}}
{{-- =============================================================== --}}
<div class="print-only">
    @include('partials._print-header', ['title' => 'Goods Received Note'])

    <table class="grn-print-table">
        {{-- Header Info --}}
        <tr>
            <td class="label-cell">Supplier Name</td>
            <td class="value-cell">{{ optional(optional($grn->purchaseOrder)->supplier)->name }}</td>
            <td class="label-cell">Received Date</td>
            <td class="value-cell">{{ \Carbon\Carbon::parse($grn->received_date)->format('d M, Y') }}</td>
        </tr>
        <tr>
            <td class="label-cell">GRN No.</td>
            <td class="value-cell">{{ $grn->grn_number }}</td>
            <td class="label-cell">PO No.</td>
            <td class="value-cell">{{ optional($grn->purchaseOrder)->po_number }}</td>
        </tr>
    </table>

    <br>

    <table class="grn-print-table">
        <thead>
            <tr>
                <th style="width: 5%;">S.No</th>
                <th style="width: 35%;">Item Name & Code</th>
                <th class="text-center" style="width: 10%;">Ordered</th>
                <th class="text-center" style="width: 10%;">Received</th>
                <th class="text-right" style="width: 10%;">Price</th>
                <th class="text-right" style="width: 15%;">Total</th>
                <th style="width: 15%;">Comments</th>
            </tr>
        </thead>
        <tbody>
            {{-- Loop logic is identical to the screen view --}}
            @foreach ($grn->items as $index => $item)
                @php
                    $poItem = optional($grn->purchaseOrder)->items->firstWhere('inventory_id', $item->inventory_id);
                    $unitPrice = optional($poItem)->unit_price ?? 0;
                    $itemTotal = $item->quantity_received * $unitPrice;
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="item-name-cell">
                        <strong>{{ optional($item->inventory)->name }}</strong>
                        <span>Code: {{ optional($item->inventory)->item_code }}</span>
                    </td>
                    <td class="text-center">{{ $item->quantity_ordered }}</td>
                    <td class="text-center">{{ $item->quantity_received }}</td>
                    <td class="text-right">{{ number_format($unitPrice, 2) }}</td>
                    <td class="text-right">{{ number_format($itemTotal, 2) }}</td>
                    <td>{{ $item->comment ?? '-' }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="total-row">
                <td colspan="2" class="text-right"><strong>Total</strong></td>
                <td class="text-center"><strong>{{ $totalOrdered }}</strong></td>
                <td class="text-center"><strong>{{ $totalReceived }}</strong></td>
                <td></td>
                <td class="text-right"><strong>{{ number_format($grandTotal, 2) }}</strong></td>
                <td></td>
            </tr>
        </tfoot>
    </table>

    <br>

    <table class="grn-print-table">
        <tr>
            <td class="remarks-label">Remarks</td>
            <td colspan="3">{{ $grn->notes ?? 'No remarks provided.' }}</td>
        </tr>
        <tr>
            <td class="label-cell">Received By</td>
            <td class="value-cell">{{ $grn->received_by }}</td>
            <td class="label-cell">Checked By</td>
            <td class="value-cell">{{ $grn->checked_by ?? 'N/A' }}</td>
        </tr>
    </table>
</div>
@endsection