@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/procurement.css') }}">
@endpush

@section('content')
<div class="billing-container">
    <nav class="procurement-tabs">
        <a href="{{ route('purchase-orders.index') }}" class="tab-link">Purchase Orders</a>
        <a href="{{ route('grns.index') }}" class="tab-link active">Goods Received Notes (GRN)</a>
    </nav>

    <div class="list-page-header">
        <h2>All Goods Received Notes</h2>
        <a href="{{ route('grns.create') }}" class="btn dark"><i class="bi bi-plus-circle"></i> Create New GRN</a>
    </div>

    <div class="form-card" style="padding: 0;">
        <table class="data-table">
            <thead>
                <tr>
                    <th>GRN Number</th>
                    <th>Related PO</th>
                    <th>Received Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($grns as $grn)
                    <tr>
                        <td>{{ $grn->grn_number }}</td>
                        <td>{{ $grn->purchase_order->po_number }}</td>
                        <td>{{ \Carbon\Carbon::parse($grn->received_date)->format('d M, Y') }}</td>
                        <td><span class="status-badge status-completed">{{ $grn->status }}</span></td>
                        <td>
                             <a href="#" class="btn" title="View"><i class="bi bi-eye-fill"></i></a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 20px;">No GRNs found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection