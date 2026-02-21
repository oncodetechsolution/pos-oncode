@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/inventory-view.css') }}">
@endpush

@section('content')
<div class="inventory-view-container">

    <div class="navigation">
        <div class="left-nav">
            <a href="{{ route('customers.index') }}" class="breadcrumb">Customers</a>
            <span class="breadcrumb-separator"><i class="fa fa-angle-right" aria-hidden="true"></i></span>
            <a href="#" class="current-item">{{ $customer['customer_id'] }}</a>
        </div>

        <a href="{{ route('customers.index') }}" class="go-back">&laquo; Go Back</a>
    </div>

    <div class="inventory-detail">
        <div class="left">
            <div class="image-wrapper">
                <?php /*<img src="{{ asset('storage/' . $customer->image) }}" alt="Customer Image"> */?>
                {{--<img src="{{ route('customers.image', $customer->id) }}" alt="Profile" width="40" height="40" style="border-radius: 50%;">--}}
                @if($customer->image)
                    <img src="{{ route('customers.image', $customer->id) }}" alt="{{ $customer->name }}">
                @else
                    {{-- This is the new placeholder, it will adapt to the size of the wrapper --}}
                    <div class="image-placeholder" style="height: 100%; border-radius: 8px;">Image</div>
                @endif

            </div>
            <p class="description"><strong> {{ $customer['customer_id'] }}</strong></p>
            <p class="description"><strong>{{ $customer['name'] }}</strong> </p>
            <p class="description"><strong> {{ $customer['note'] }}</strong></p>

        </div>

        <div class="divider"></div>

        <div class="right">
            <p><strong>Phone:</strong> {{ $customer['phone'] }}</p>
            <p><strong>Email:</strong> {{ $customer['email'] }}</p>
            <p><strong>Address:</strong> {{ $customer['address'] }}</p>
            <p><strong>Type:</strong> {{ $customer['type'] }}</p>

            <p><strong>Total Purchase:</strong>
                {{ $currencySymbol }} {{ number_format($totalPurchase  * $currencyRate, 2) }}
            </p>
            <p><strong>Total Paid:</strong>
                {{ $currencySymbol }} {{ number_format($totalPaid  * $currencyRate, 2) }}
            </p>
            <p><strong>Total Due:</strong>
                {{ $currencySymbol }} {{ number_format($totalDue  * $currencyRate, 2) }}
            </p>

           <p><strong>Due Status:</strong> {{ $dueStatus}}</p>

            
            <p><strong>Status:</strong> {{ $customer['status'] }}</p>
        </div>
    </div>

    <!-- ================= START: NEW PAYMENT HISTORY SECTION ================= -->
    <div class="payment-history-container">
        <div class="table-header">
            <h3>Payment History</h3>
            
            <div class="filter-form">
                <form method="GET" action="{{ route('customer.view', $customer->id) }}" id="status-filter-form">
                    <select name="status" onchange="document.getElementById('status-filter-form').submit();">
                        <option value="all" {{ $statusFilter == 'all' ? 'selected' : '' }}>All Dues</option>
                        <option value="completed" {{ $statusFilter == 'completed' ? 'selected' : '' }}>Completed</option>
                        <option value="pending" {{ $statusFilter == 'pending' ? 'selected' : '' }}>Pending</option>
                    </select>
                </form>
                <a href="{{ route('settlements.customers.show', ['customer_id' => $customer->id]) }}" class="settlement-btn">Settle Dues</a>
            </div>
        </div>

        <table class="due-table">
            <thead>
                <tr>
                    <th><input type="checkbox" id="select-all-checkbox"></th>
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
                    <td><input type="checkbox" class="record-checkbox"></td>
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
                    <td colspan="7" style="text-align: center; padding: 20px;">No payment records found for this customer.</td>
                </tr>
                @endforelse
            </tbody>
        </table>

        <div class="pagination-container">
           {{-- {{ $paymentRecords->appends(['status' => $statusFilter])->links() }} --}}
           {{ $paymentRecords->appends(['status' => $statusFilter])->links('pagination::default') }}
        </div>
    </div>
    <!-- ================== END: NEW PAYMENT HISTORY SECTION ================== -->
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