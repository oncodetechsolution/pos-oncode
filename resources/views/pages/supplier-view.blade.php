@extends('layouts.app')

@push('styles')
{{-- Use the same consistent stylesheet --}}
<link rel="stylesheet" href="{{ asset('css/inventory-view.css') }}">
@endpush

@section('content')
<div class="inventory-view-container">

    <div class="navigation">
        <div class="left-nav">
            <a href="{{ route('supplier.index') }}" class="breadcrumb">Suppliers</a>
            <span class="breadcrumb-separator"><i class="fa fa-angle-right" aria-hidden="true"></i></span>
            <a href="#" class="current-item">{{ $supplier->name }}</a>
        </div>
        <a href="{{ route('supplier.index') }}" class="go-back">« Go Back to Suppliers</a>
    </div>

    <div class="payment-history-container" style="margin-top: 1rem;">
        <div class="table-header">
            <h3>Payment History for {{ $supplier->name }}</h3>
            
            @if(strtolower($supplier->name) !== 'cash')
                <div class="filter-form">
                    <form method="GET" action="{{ route('suppliers.view', $supplier->id) }}" id="status-filter-form">
                        <select name="status" onchange="document.getElementById('status-filter-form').submit();">
                            <option value="all" {{ $statusFilter == 'all' ? 'selected' : '' }}>All Dues</option>
                            <option value="completed" {{ $statusFilter == 'completed' ? 'selected' : '' }}>Completed</option>
                            <option value="pending" {{ $statusFilter == 'pending' ? 'selected' : '' }}>Pending</option>
                        </select>
                    </form>
                    <a href="{{ route('settlements.suppliers.show', ['supplier_id' => $supplier->id]) }}" class="settlement-btn">Settle Dues</a>
                </div>
            @endif
        </div>

        <table class="due-table">
            <thead>
                <tr>
                    @if(strtolower($supplier->name) !== 'cash')
                        <th><input type="checkbox" id="select-all-checkbox"></th>
                    @endif
                    <th>Date</th>
                    <th>Reference</th>
                    <th>Total Bill</th>
                    <th>Paid</th>
                    <th>Due</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($paymentRecords as $record)
                <tr>
                    @if(strtolower($supplier->name) !== 'cash')
                        <td><input type="checkbox" class="record-checkbox"></td>
                    @endif
                    <td>{{ \Carbon\Carbon::parse($record->payment_date)->format('Y-m-d') }}</td>
                    <td>{{ $record->reference_id ?? 'N/A' }}</td>
                    <td>{{ $currencySymbol }} {{ number_format($record->subtotal * $currencyRate, 2) }}</td>
                    <td>{{ $currencySymbol }} {{ number_format($record->paid_amount * $currencyRate, 2) }}</td>
                    <td>{{ $currencySymbol }} {{ number_format($record->due_amount * $currencyRate, 2) }}</td>
                    <td>
                        @if($record->due_amount <= 0)
                            <span class="status-badge status-completed">Completed</span>
                        @else
                            <span class="status-badge status-pending">Pending</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="{{ strtolower($supplier->name) !== 'cash' ? '7' : '6' }}" style="text-align: center; padding: 20px;">
                        No payment records found for this supplier.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>

        <div class="pagination-container">
           {{ $paymentRecords->appends(['status' => $statusFilter])->links('pagination::default') }}
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const selectAllCheckbox = document.getElementById('select-all-checkbox');
    const recordCheckboxes = document.querySelectorAll('.record-checkbox');

    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function() {
            recordCheckboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });
    }
});
</script>
@endpush