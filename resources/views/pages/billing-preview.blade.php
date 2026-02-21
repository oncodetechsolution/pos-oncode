@extends('layouts.app')

@push('styles')
    {{-- This is for the on-screen preview --}}
    <link rel="stylesheet" href="{{ asset('css/billing-preview.css') }}">
    {{-- This is ONLY for the printed version --}}
    <link rel="stylesheet" href="{{ asset('css/print-invoice.css') }}" media="print">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
@endpush

@section('content')
{{-- =================================================================== --}}
{{-- 1. ON-SCREEN PREVIEW (This part remains visible on the webpage) --}}
{{-- =================================================================== --}}
<div class="history-container screen-only">
    <div class="top-bar no-print">
        <a href="{{ route('invoices.generate') }}" class="back-link">
            <i class="fa fa-angle-double-left" aria-hidden="true"></i> Back to Billing
        </a>
    </div>

    <div class="header-grid">
        <div class="left-info">
            <p><strong>Invoice No:</strong> {{ $invoice->invoice_id ?? $invoice->draft_invoice_id }}</p>
            <p><strong>Date:</strong> {{ $invoice->billing_date }}</p>
            <p><strong>Due Date:</strong> {{ $invoice->due_date ?? 'xxxx-xx-xx' }}</p>
        </div>
        <div class="right-info">
            <p><strong>Customer Name:</strong> {{ $invoice->customer->name }}</p>
            <p><strong>Prepared By:</strong> {{ $invoice->prepared_by }}</p>
        </div>
    </div>

    <div class="table-section">
        <table class="item-table">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Quantity</th>
                    <th>Discount</th>
                    <th>Tax</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($invoice->items as $item)
                    <tr>
                        <td>
                            <strong>{{ $item->inventory->item_code ?? '-' }}</strong><br>
                            <span>{{ $item->inventory->name ?? 'N/A' }}</span>
                        </td>
                        <td>{{ $item->quantity }}</td>
                        <td>{{ $currencySymbol }} {{ number_format($item->discount * $currencyRate, 2) }}</td>
                        <td>{{ number_format($item->tax, 2) }}%</td>
                        <td>{{ $currencySymbol }} {{ number_format($item->total * $currencyRate, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="summary-box">
            {{-- Calculate totals for screen view --}}
            @php
                $subtotal = $invoice->items->sum(function($item) { return $item->unit_price * $item->quantity; });
                $itemDiscounts = $invoice->items->sum('discount');
                $cashDiscount = $invoice->cash_discount ?? 0;
                $totalDiscount = $itemDiscounts + $cashDiscount;
                $totalTax = $invoice->items->sum(function($item) { return ($item->unit_price * $item->quantity) * ($item->tax / 100); });
                $netTotal = $subtotal + $totalTax - $totalDiscount;
            @endphp
            <?php /* <p><strong>Subtotal:</strong> {{ $currencySymbol }} {{ number_format($subtotal * $currencyRate, 2) }}</p>
            <p><strong>Total Discount:</strong> {{ $currencySymbol }} {{ number_format($totalDiscount * $currencyRate, 2) }}
                <br><small>(includes cash discount: {{ $currencySymbol }} {{ number_format($cashDiscount * $currencyRate, 2) }})</small>
            </p>
            <p><strong>Total Tax:</strong> {{ $currencySymbol }} {{ number_format($totalTax * $currencyRate, 2) }}</p>
            <hr>
            <p><strong>Net Total: {{ $currencySymbol }} {{ number_format($netTotal * $currencyRate, 2)}}</strong></p>

            */ ?>
            {{-- This is the NEW, corrected code --}}
            <p>
                <strong>Subtotal:</strong>
                <span class="summary-value">{{ $currencySymbol }} {{ number_format($subtotal * $currencyRate, 2) }}</span>
            </p>
            <p>
                <strong>Total Discount:</strong>
                <span class="summary-value">
                    {{ $currencySymbol }} {{ number_format($totalDiscount * $currencyRate, 2) }}
                    <small>(includes cash discount: {{ $currencySymbol }} {{ number_format($cashDiscount * $currencyRate, 2) }})</small>
                </span>
            </p>
            <p>
                <strong>Total Tax:</strong>
                <span class="summary-value">{{ $currencySymbol }} {{ number_format($totalTax * $currencyRate, 2) }}</span>
            </p>
            <hr>
            <p class="net-total-line">
                <strong>Net Total:</strong>
                <span class="summary-value">{{ $currencySymbol }} {{ number_format($netTotal * $currencyRate, 2)}}</span>
            </p>
            <div class="no-print summary-value" style="margin-top: 15px;">
                <button class="btn print"><i class="bi bi-printer"></i> Print</button>
            </div>
        </div>
    </div>
</div>


{{-- =================================================================== --}}
{{-- 2. PRINT VIEW (This part is hidden on screen, visible only when printing) --}}
{{-- =================================================================== --}}
<div class="invoice-print-view print-only">
    
    <?php /*<header class="print-header">
        <h1>BillTrack</h1>
        <p>{{ Auth::user()->email ?? '' }}</p>
        <p>{{ Auth::user()->phone ?? '' }}</p>
    </header>*/?>

    {{-- ✅ ADD THIS NEW DYNAMIC HEADER --}}
    <header class="print-header">
        @if($shopProfile && $shopProfile->shop_logo)
            <div class="logo-container">
                <img src="{{ route('shop.logo') }}" alt="Shop Logo" class="print-logo">
            </div>
        @endif
        
        {{-- Use shop profile data with fallbacks --}}
        <h1>{{ $shopProfile->shop_name ?? config('app.name') }}</h1>
        @if($shopProfile && $shopProfile->shop_address)
            <p>{{ $shopProfile->shop_address }}</p>
        @endif
        @if($shopProfile && $shopProfile->shop_phone)
            <p>Phone: {{ $shopProfile->shop_phone ?? 'N/A' }}</p>
        @endif
    </header>


    <section class="print-details">
        <div class="detail-row">
            <p><strong>CUSTOMER:</strong> <strong>{{ $invoice->customer->name }}</strong></p>
        </div>
        <div class="detail-row">
            <p>Salesman: {{ $invoice->prepared_by }}</p>
        </div>
        <div class="detail-row">
            <p>Invoice No: {{ $invoice->invoice_id ?? $invoice->draft_invoice_id }}</p>
        </div>
        <div class="detail-row">
            <p>Date: {{ \Carbon\Carbon::parse($invoice->billing_date)->format('Y-m-d') }}</p>
            <p>Due: {{ $invoice->due_date ? \Carbon\Carbon::parse($invoice->due_date)->format('Y-m-d') : 'N/A' }}</p>
        </div>
    </section>

    <table class="print-table">
        <thead>
            <tr>
                <th>Code</th>
                <th>Rate</th>
                <th>Qty</th>
                <th>Value</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->items as $item)
                <tr>
                    <td>{{ $item->inventory->item_code ?? '-' }}</td>
                    <td>
                        <div class="item-name">{{ $item->inventory->name ?? 'N/A' }}</div>
                        <div class="item-price">{{ number_format($item->unit_price * $currencyRate, 2) }}</div>
                    </td>
                    <td>{{ $item->quantity }}</td>
                    <td>{{ number_format($item->total * $currencyRate, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    
    {{-- Calculate totals for print view (using variables from screen view calculation) --}}
    @php
        // Find paid amount from payment_records if available
        $paymentRecord = \App\Models\PaymentRecord::where('source_type', 'App\Models\Invoice')
                                                  ->where('source_id', $invoice->id)
                                                  ->first();
        $receivedAmount = $paymentRecord ? $paymentRecord->paid_amount : 0;
        $balanceAmount = $paymentRecord ? $paymentRecord->due_amount : $netTotal;
    @endphp

    
    <section class="print-summary">
        <div class="summary-line">
            <span class="label">Invoice Type:</span>
            <span class="value">{{ strtolower($invoice->customer->name) === 'cash' ? 'Cash' : 'Credit' }}</span>
        </div>
        <div class="summary-line">
            <span class="label">Invoice Discount:</span>
            <span class="value">{{ number_format($cashDiscount * $currencyRate, 2) }}</span>
        </div>
        <div class="summary-line">
            <span class="label">Item Discount:</span>
            <span class="value">{{ number_format($itemDiscounts * $currencyRate, 2) }}</span>
        </div>
        <div class="summary-line total">
            <span class="label">Total:</span>
            <span class="value">{{ $currencySymbol }} {{ number_format($netTotal * $currencyRate, 2) }}</span>
        </div>
        <div class="summary-line">
            <span class="label">Received:</span>
            <span class="value">{{ number_format($receivedAmount * $currencyRate, 2) }}</span>
        </div>
        <div class="summary-line">
            <span class="label">Balance:</span>
            <span class="value">{{ number_format($balanceAmount * $currencyRate, 2) }}</span>
        </div>
        {{-- Total Balance might be redundant if Balance covers it, but including as requested --}}
        <div class="summary-line">
            <span class="label">Total Balance:</span>
            <span class="value">{{ number_format($balanceAmount * $currencyRate, 2) }}</span>
        </div>
    </section>

    <?php /*<footer class="print-footer">
        <p>Thank you, Come Again!</p>
    </footer>*/?>
    {{-- ✅ ADD THIS NEW DYNAMIC FOOTER --}}
    <footer class="print-footer">
        <p class="thank-you-text">Thank you, Come Again!</p>
        
        @php
            $appSettings = app_settings();
        @endphp

        @if($appSettings && ($appSettings->app_name || $appSettings->app_phone))
            <pre class="powered-by-text">
                Powered by {{ $appSettings->app_name ?? '' }}
                @if($appSettings->app_phone)
                    - {{ $appSettings->app_phone }}
                @endif
            </pre>
        @endif
    </footer>

</div>
@endsection

@push('scripts')
<script>
    document.querySelector('.print').addEventListener('click', function () {
        window.print();
    });

    // ✅ ADD THIS NEW SCRIPT BLOCK
    // This script checks for the 'print=true' URL parameter and triggers the print dialog on page load.
    document.addEventListener('DOMContentLoaded', function() {
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('print') === 'true') {
            // Use a small timeout to ensure the page content is fully rendered before printing
            setTimeout(function() {
                window.print();
            }, 500); // 500ms is a safe delay
        }
    });
</script>
@endpush