@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/procurement.css') }}">
@endpush

@section('content')
<div class="billing-container">
    <nav class="procurement-tabs">
        <a href="{{ route('purchase-orders.index') }}" class="tab-link active">Purchase Orders</a>
        <a href="{{ route('grns.index') }}" class="tab-link">Goods Received Notes (GRN)</a>
    </nav>

    <div class="list-page-header">
        <h2>All Purchase Orders</h2>
        <a href="{{ route('purchase-orders.create') }}" class="btn dark"><i class="bi bi-plus-circle"></i> Create New PO</a>
    </div>

    <div class="form-card" style="padding: 0;">
        <table class="data-table">
            <thead>
                <tr>
                    <th>PO Number</th>
                    <th>Supplier</th>
                    <th>Order Date</th>
                    <th>Total Amount</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($purchaseOrders as $po)
                    <tr>
                        <td>{{ $po->po_number }}</td>
                        <td>{{ $po->supplier->name }}</td>
                        <td>{{ \Carbon\Carbon::parse($po->order_date)->format('d M, Y') }}</td>
                        <td>{{ number_format($po->total_amount, 2) }}</td>
                        <td>
                            <span class="status-badge status-{{ str_replace(' ', '-', strtolower($po->status)) }}">
                                {{ $po->status }}
                            </span>
                        </td>
                        <td>
                            <a href="#" class="btn" title="View"><i class="bi bi-eye-fill"></i></a>
                            <a href="#" class="btn" title="Edit"><i class="bi bi-pencil-fill"></i></a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 20px;">No purchase orders found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection