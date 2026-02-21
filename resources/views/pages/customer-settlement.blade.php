@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/settlement.css') }}">
@endpush

@section('content')
<div class="settlement-container">
    {{-- Display success or error messages --}}
    @if(session('success'))
        <div class="alert alert-success" style="background-color: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin-bottom: 15px;">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger" style="background-color: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin-bottom: 15px;">{{ session('error') }}</div>
    @endif

    {{-- ✅ ADD THIS BLOCK TO DISPLAY VALIDATION ERRORS --}}
    @if ($errors->any())
        <div class="alert alert-danger" style="background-color: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin-bottom: 15px;">
            <strong>Whoops! Something went wrong.</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif


    <div class="settlement-sections">
        <!-- LEFT FORM to select customer and show dues -->
        <form class="left-form" method="GET" action="{{ route('settlements.customers.show') }}">
            <label for="customer-select">Select Customer</label>
            <select id="customer-select" name="customer_id" class="input-full">
                <option value="">-- Select a Customer --</option>
                @foreach ($customers as $customer)
                    <option value="{{ $customer->id }}" {{ $selectedCustomerId == $customer->id ? 'selected' : '' }}>
                        {{ $customer->name }}
                    </option>
                @endforeach
            </select>
            <button type="submit" class="btn full-width">Show Dues</button>
        </form>

        <!-- RIGHT FORM to process payment -->
        <form class="right-form" method="POST" action="{{ route('settlements.pay') }}" id="payment-form">
            @csrf
            <input type="hidden" name="party_type" value="customer">
            <input type="hidden" name="party_id" value="{{ $selectedCustomerId }}">

            <div class="info-row">
                <label>Total Due:</label>
                <span id="total-due-display">{{-- Assume currency helper or config --}} {{ config('settings.currency_symbol', 'LKR') }} 0.00</span>
            </div>
            <div class="info-row">
                <label for="cash-amount-input">Cash Amount:</label>
                <input type="number" step="0.01" id="cash-amount-input" name="cash_amount" class="input-small" value="0">
            </div>
            <!-- ================= START: NEW BANK PAYMENT TOGGLE & FIELDS ================= -->
            <div class="info-row toggle-switch-container">
                <label for="pay-via-bank-toggle">Pay via Bank</label>
                <label class="toggle-switch">
                    <input type="checkbox" id="pay-via-bank-toggle" name="pay_via_bank">
                    <span class="slider"></span>
                </label>
            </div>
            
            <div id="bank-payment-details" style="display: none;">
                <div class="info-row">
                    {{--<label>Bank Account</label>--}}
                    <select name="bank_account_id" class="input-small">
                        <option value="">Select a bank...</option>
                        @foreach($bankAccounts as $account)
                            @if($account->name !== 'Cash')
                                <option value="{{ $account->id }}">{{ $account->name }} ({{ $account->account_type }})</option>
                            @endif
                        @endforeach
                    </select>
                </div>
                <div class="info-row">
                    {{--<label>Reference ID</label>--}}
                    <input type="text" name="reference_id" class="input-small" placeholder="Cheque No / Ref ID">
                </div>
            </div>
            <!-- ================== END: NEW BANK PAYMENT TOGGLE & FIELDS ================== -->
            <div class="info-row">
                <label>Pending Due:</label>
                <span id="pending-due-display">{{ config('settings.currency_symbol', 'LKR') }} 0.00</span>
            </div>
            <div class="info-row">
                <label>Balance:</label>
                <span id="balance-display">{{ config('settings.currency_symbol', 'LKR') }} 0.00</span>
            </div>
            <div class="pay-btn-container">
                <button type="submit" class="btn pay-btn" id="pay-btn" disabled>Pay</button>
            </div>
        </form>
    </div>

    @if($dues->isNotEmpty())
    <!-- DUE TABLE -->
    <table class="due-table">
        <thead>
            <tr>
                <th><input type="checkbox" id="select-all-checkbox"></th>
                <th>Date</th>
                <th>Reference</th>
                <th>Total Bill</th>
                <th>Paid</th>
                <th>Due</th>
            </tr>
        </thead>
        <tbody id="dues-table-body">
            @foreach ($dues as $due)
            <tr>
                <td>
                    <input type="checkbox" class="due-checkbox" name="record_ids[]" value="{{ $due->id }}" data-due="{{ $due->due_amount }}">
                </td>
                <td>{{ \Carbon\Carbon::parse($due->payment_date)->format('Y-m-d') }}</td>
                <td>{{ $due->reference_id }}</td>
                <td>{{ config('settings.currency_symbol', 'LKR') }} {{ number_format($due->subtotal, 2) }}</td>
                <td>{{ config('settings.currency_symbol', 'LKR') }} {{ number_format($due->paid_amount, 2) }}</td>
                <td>{{ config('settings.currency_symbol', 'LKR') }} {{ number_format($due->due_amount, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @elseif($selectedCustomerId)
        <p class="no-dues-message">No outstanding dues found for the selected customer.</p>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const currencySymbol = '{{ config('settings.currency_symbol', 'LKR') }}';
    const selectAllCheckbox = document.getElementById('select-all-checkbox');
    const dueCheckboxes = document.querySelectorAll('.due-checkbox');
    const totalDueDisplay = document.getElementById('total-due-display');
    const cashAmountInput = document.getElementById('cash-amount-input');
    const pendingDueDisplay = document.getElementById('pending-due-display');
    const balanceDisplay = document.getElementById('balance-display'); // <-- 1. ADD THIS LINE
    const payBtn = document.getElementById('pay-btn');

    function formatCurrency(amount) {
        return `${currencySymbol} ${parseFloat(amount).toFixed(2)}`;
    }

    function updateTotals() {
        let totalDue = 0;
        dueCheckboxes.forEach(checkbox => {
            if (checkbox.checked) {
                totalDue += parseFloat(checkbox.dataset.due);
            }
        });

        const cashAmount = parseFloat(cashAmountInput.value) || 0;
        const pendingDue = totalDue - cashAmount;

        totalDueDisplay.textContent = formatCurrency(totalDue);
        pendingDueDisplay.textContent = formatCurrency(pendingDue > 0 ? pendingDue : 0);

        // --- 2. ADD THESE TWO LINES FOR THE NEW BALANCE DISPLAY ---
        const balance = pendingDue < 0 ? pendingDue : 0;
        balanceDisplay.textContent = formatCurrency(balance);
        // --- END OF NEW LINES ---

        // Enable/disable pay button
        payBtn.disabled = !(totalDue > 0 && cashAmount > 0);
    }

    // if (selectAllCheckbox) {
    //     selectAllCheckbox.addEventListener('change', function() {
    //         dueCheckboxes.forEach(checkbox => {
    //             checkbox.checked = this.checked;
    //         });
    //         updateTotals();
    //     });
    // }
    // --- THIS IS THE FUNCTIONALITY YOU ASKED FOR ---
    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function() {
            // When the header checkbox changes, loop through all row checkboxes
            dueCheckboxes.forEach(checkbox => {
                // Set their 'checked' state to match the header checkbox
                checkbox.checked = this.checked;
            });
            // After changing all checkboxes, recalculate the totals
            updateTotals();
        });
    }

    dueCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', updateTotals);
    });

    cashAmountInput.addEventListener('input', updateTotals);

    // Initial calculation on page load if there are pre-checked boxes
    updateTotals();

    // ✅ ADD THIS NEW BLOCK OF CODE
    const paymentForm = document.getElementById('payment-form');
    if (paymentForm) {
        paymentForm.addEventListener('submit', function(event) {
            // Find all checkboxes that are checked
            const checkedDues = document.querySelectorAll('.due-checkbox:checked');

            // If no checkboxes are checked, prevent the form from submitting
            if (checkedDues.length === 0) {
                alert('Please select at least one due record to pay.');
                event.preventDefault(); // Stop the form submission
                return;
            }

            // For each checked checkbox, create a hidden input field inside the form
            checkedDues.forEach(checkbox => {
                const hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.name = 'record_ids[]'; // The name must match what the controller expects
                hiddenInput.value = checkbox.value;
                paymentForm.appendChild(hiddenInput);
            });

            // The form will now submit with the hidden inputs included.
        });
    }
    // --- ADD THIS NEW SCRIPT BLOCK ---
    const bankToggle = document.getElementById('pay-via-bank-toggle');
    const bankDetails = document.getElementById('bank-payment-details');

    if (bankToggle && bankDetails) {
        bankToggle.addEventListener('change', function() {
            bankDetails.style.display = this.checked ? 'block' : 'none';
        });
    }



});
</script>
@endpush