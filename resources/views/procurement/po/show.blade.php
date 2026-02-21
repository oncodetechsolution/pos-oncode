@extends('layouts.app')

@push('styles')
    {{-- Only the on-screen preview styles are needed --}}
    <link rel="stylesheet" href="{{ asset('css/billing-preview.css') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
@endpush

@section('content')
<div class="history-container">
    <div class="top-bar">
        <a href="{{ route('procurement.history') }}" class="back-link">
            <i class="fa fa-angle-double-left" aria-hidden="true"></i> Back to Procurement History
        </a>
    </div>

    <div class="header-grid">
        <div class="left-info">
            <p><strong>Purchase Order No:</strong> {{ $purchaseOrder->po_number }}</p>
            <p><strong>Order Date:</strong> {{ \Carbon\Carbon::parse($purchaseOrder->order_date)->format('d M, Y') }}</p>
            <p><strong>Expected Delivery:</strong> {{ $purchaseOrder->expected_date ? \Carbon\Carbon::parse($purchaseOrder->expected_date)->format('d M, Y') : 'N/A' }}</p>
            <p><strong>Status:</strong> <span class="status-badge status-{{ str_replace(' ', '-', strtolower($purchaseOrder->status)) }}">{{ $purchaseOrder->status }}</span></p>
        </div>
        <div class="right-info">
            <p><strong>Supplier Details:</strong></p>
            <p>{{ optional($purchaseOrder->supplier)->name }}</p>
            <p>{{ optional($purchaseOrder->supplier)->address }}</p>
            <p>{{ optional($purchaseOrder->supplier)->contact_number }}</p>
        </div>
    </div>

    <div class="table-section">
        <table class="item-table">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Qty</th>
                    <th>Price</th>
                    <th>Discount</th>
                    <th>Tax</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($purchaseOrder->items as $item)
                    <tr>
                        <td>
                            <strong>{{ optional($item->inventory)->item_code }}</strong><br>
                            <span>{{ optional($item->inventory)->name }}</span>
                        </td>
                        <td>{{ $item->quantity }}</td>
                        <td>{{ $currencySymbol }} {{ number_format($item->unit_price, 2) }}</td>
                        <td>{{ $currencySymbol }} {{ number_format($item->discount_amount, 2) }}</td>
                        <td>{{ number_format($item->tax_percentage, 2) }}%</td>
                        <td>{{ $currencySymbol }} {{ number_format($item->total, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="summary-box">
            @php
                $subtotal = $purchaseOrder->items->sum(function($item) { return $item->unit_price * $item->quantity; });
                $totalDiscount = $purchaseOrder->items->sum('discount_amount');
                $totalTax = $purchaseOrder->items->sum(function($item) { return ($item->unit_price * $item->quantity) * ($item->tax_percentage / 100); });
                $netTotal = $purchaseOrder->total_amount;
            @endphp
            <p>
                <strong>Subtotal:</strong>
                <span class="summary-value">{{ $currencySymbol }} {{ number_format($subtotal, 2) }}</span>
            </p>
            <p>
                <strong>Total Discount:</strong>
                <span class="summary-value">{{ $currencySymbol }} {{ number_format($totalDiscount, 2) }}</span>
            </p>
            <p>
                <strong>Total Tax:</strong>
                <span class="summary-value">{{ $currencySymbol }} {{ number_format($totalTax, 2) }}</span>
            </p>
            <hr>
            <p class="net-total-line">
                <strong>Net Total:</strong>
                <span class="summary-value">{{ $currencySymbol }} {{ number_format($netTotal, 2)}}</span>
            </p>
        </div>
    </div>
</div>
@endsection