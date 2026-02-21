@extends('layouts.app')

@push('styles')
    {{-- This is for the on-screen preview --}}
    <link rel="stylesheet" href="{{ asset('css/billing-preview.css') }}">
    {{-- ✅ This is ONLY for the printed version --}}
    <link rel="stylesheet" href="{{ asset('css/print-invoice.css') }}" media="print">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
@endpush

@section('content')
{{-- =================================================================== --}}
{{-- 1. ON-SCREEN PREVIEW (This part remains visible on the webpage) --}}
{{-- =================================================================== --}}
<div class="history-container screen-only">
    <div class="top-bar no-print">
        <a href="{{ route('purchase.history') }}" class="back-link">
            <i class="fa fa-angle-double-left" aria-hidden="true"></i> Back to Purchases
        </a>
    </div>

    <div class="header-grid">
        <div class="left-info">
            <p><strong>Purchase Order No:</strong> {{ $order->order_id }}</p>
            <p><strong>Date:</strong> {{ $order->purchase_date }}</p>
            <p><strong>Due Date:</strong> {{ $order->due_date ?? 'N/A' }}</p>
        </div>
        <div class="right-info">
            <p><strong>Supplier:</strong></p>
            <p>{{ $order->supplier->name ?? '' }}</p>
            <p>{{ $order->supplier->address ?? '' }}</p>
            <p>{{ $order->supplier->contact_number ?? '' }}</p>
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
                @foreach ($order->items as $item)
                    <tr>
                        <td>
                            <strong>{{ $item->inventory->item_code ?? '-' }}</strong><br>
                            <span>{{ $item->inventory->name ?? 'N/A' }}</span>
                        </td>
                        <td>{{ $item->quantity }}</td>
                        <td>{{ $currencySymbol }} {{ number_format($item->discount, 2) }}</td>
                        <td>{{ number_format($item->tax, 2) }}%</td>
                        <td>{{ $currencySymbol }} {{ number_format($item->total, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="summary-box">
            @php
                $subtotal = $order->items->sum(function($item) { return $item->unit_price * $item->quantity; });
                $itemDiscounts = $order->items->sum('discount');
                $cashDiscount = $order->cash_discount ?? 0;
                $totalDiscount = $itemDiscounts + $cashDiscount;
                $totalTax = $order->items->sum(function($item) { return ($item->unit_price * $item->quantity) * ($item->tax / 100); });
                $netTotal = $subtotal + $totalTax - $totalDiscount;
            @endphp
            <?php /*<p><strong>Subtotal:</strong> {{ $currencySymbol }} {{ number_format($subtotal, 2) }}</p>
            <p><strong>Total Discount:</strong> {{ $currencySymbol }} {{ number_format($totalDiscount, 2) }}
                <br><small>(includes cash discount: {{ $currencySymbol }} {{ number_format($cashDiscount, 2) }})</small>
            </p>
            <p><strong>Total Tax:</strong> {{ $currencySymbol }} {{ number_format($totalTax, 2) }}</p>
            <hr>
            <p><strong>Net Total: {{ $currencySymbol }} {{ number_format($netTotal, 2) }}</strong></p>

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
    </header> */?>
    {{-- ✅ ADD THIS NEW DYNAMIC HEADER --}}
    <header class="print-header">
        @if($shopProfile && $shopProfile->shop_logo)
            <div class="logo-container">
                <img src="{{ route('shop.logo') }}" alt="Shop Logo" class="print-logo">
            </div>
        @endif
        
        <h1>{{ $shopProfile->shop_name ?? config('app.name') }}</h1>
        @if($shopProfile && $shopProfile->shop_address)
            <p>{{ $shopProfile->shop_address }}</p>
        @endif
        @if($shopProfile && $shopProfile->shop_phone)
            <p>Phone: {{ $shopProfile->shop_phone ?? 'N/A' }}</p>
        @endif
    </header>


    <section class="print-details">
        {{-- ✅ FIX: Changed labels and variables to match Purchase Order --}}
        <div class="detail-row">
            <p><strong>SUPPLIER:</strong> <strong>{{ $order->supplier->name }}</strong></p>
        </div>
        <div class="detail-row">
            <p>PO No: {{ $order->order_id }}</p>
        </div>
        <div class="detail-row">
            <p>Date: {{ \Carbon\Carbon::parse($order->purchase_date)->format('Y-m-d') }}</p>
            <p>Due: {{ $order->due_date ? \Carbon\Carbon::parse($order->due_date)->format('Y-m-d') : 'N/A' }}</p>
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
            @foreach($order->items as $item)
                <tr>
                    <td>{{ $item->inventory->item_code ?? '-' }}</td>
                    <td>
                        <div class="item-name">{{ $item->inventory->name ?? 'N/A' }}</div>
                        <div class="item-price">{{ number_format($item->unit_price, 2) }}</div>
                    </td>
                    <td>{{ $item->quantity }}</td>
                    <td>{{ number_format($item->total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    
    @php
        // ✅ FIX: Query PaymentRecord for 'App\Models\Order'
        $paymentRecord = \App\Models\PaymentRecord::where('source_type', 'App\Models\Order')
                                                  ->where('source_id', $order->id)
                                                  ->first();
        $paidAmount = $paymentRecord ? $paymentRecord->paid_amount : 0;
        $balanceAmount = $paymentRecord ? $paymentRecord->due_amount : $netTotal;
    @endphp

    <section class="print-summary">
        <div class="summary-line">
            <span class="label">Order Type:</span>
            <span class="value">{{ strtolower($order->supplier->name) === 'cash' ? 'Cash' : 'Credit' }}</span>
        </div>
        <div class="summary-line">
            <span class="label">PO Discount:</span>
            <span class="value">{{ number_format($cashDiscount, 2) }}</span>
        </div>
        <div class="summary-line">
            <span class="label">Item Discount:</span>
            <span class="value">{{ number_format($itemDiscounts, 2) }}</span>
        </div>
        <div class="summary-line total">
            <span class="label">Total:</span>
            <span class="value">{{ $currencySymbol }} {{ number_format($netTotal, 2) }}</span>
        </div>
        <div class="summary-line">
            <span class="label">Paid:</span>
            <span class="value">{{ number_format($paidAmount, 2) }}</span>
        </div>
        <div class="summary-line">
            <span class="label">Balance:</span>
            <span class="value">{{ number_format($balanceAmount, 2) }}</span>
        </div>
        <div class="summary-line">
            <span class="label">Total Balance:</span>
            <span class="value">{{ number_format($balanceAmount, 2) }}</span>
        </div>
    </section>

    <?php /*<footer class="print-footer">
        <p>Thank you!</p>
    </footer> */?>
    {{-- ✅ ADD THIS NEW DYNAMIC FOOTER --}}
    <footer class="print-footer">
        <p class="thank-you-text">Thank you Come Again!</p>
        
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