@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/billing-history.css') }}">
<link rel="stylesheet" href="{{ asset('css/grn-pi-edit.css') }}">

@endpush

@section('content')
{{-- Alert Messages --}}
<div id="alert-box" class="alert-box"></div>

<div class="history-main-card"> {{-- ✅ ADD THIS WRAPPER DIV --}}
{{-- ✅ RESTRUCTURED FILTER FORM FOR LAYOUT --}}
<form method="GET" action="{{ route('purchase.history') }}">
    <div class="table-header">
        {{-- This is the left side --}}
        <div class="search-container">
            <input type="text" id="search-purchases" name="search" placeholder="Search by ID or Supplier" value="{{ request('search') }}">
        </div>

        {{-- This is the right side --}}
        <div class="filter-controls">
            <div class="filter-container">
                <label for="start_date">From:</label>
                <input type="date" id="start_date" name="start_date" value="{{ request('start_date') }}">
                
                <label for="end_date">To:</label>
                <input type="date" id="end_date" name="end_date" value="{{ request('end_date') }}">
                
                <button type="submit" class="btn btn-primary">Filter</button>

                {{-- ✅ ADDED: Clear Filter Button --}}
                <a href="{{ route('purchase.history') }}" class="btn btn-secondary">Clear</a>
            </div>

            <?php /*
            {{-- ✅ START: CONDITIONAL DELETE BUTTON --}}
            @if(!auth()->user()->hasPermission('cashier'))
            <div>
                <button type="button" class="delete-button" onclick="prepareDelete()">Delete</button>
            </div>
            @endif
            {{-- ✅ END: CONDITIONAL DELETE BUTTON --}} */?>
        </div>
    </div>
</form>
    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="delete-modal">
        <div class="modal-content">
            <p>Are you sure you want to delete the selected items?</p>
            <div class="modal-actions">
                <button class="btn cancel-btn" onclick="closeDeleteModal()">Cancel</button>
                <button class="btn confirm-delete-btn" onclick="confirmDelete()">Delete</button>
            </div>
        </div>
    </div>



{{-- Tabs --}}
<div class="tabs">
    {{-- ✅ START: MODIFICATION - Use total() instead of count() --}}
    {{-- When paginating, ->count() only shows the items on the current page. --}}
    {{-- ->total() shows the total number of records across all pages. --}}
    <button class="tab-btn active" onclick="switchTab('confirmed')">Finalized ({{ $confirmedOrders->total() }})</button>
    <button class="tab-btn" onclick="switchTab('draft')">Drafts ({{ $draftOrders->total() }})</button>
    {{-- ✅ END: MODIFICATION --}}
</div>

{{-- Draft Purchases --}}
<div id="tab-draft" class="tab-content ">
    <table class="invoices-table draft-invoices-table">
        <thead>
            <tr>
                <th><input type="checkbox" onclick="toggleAll(this, 'draft')"></th>
                <th>Invoice ID</th>
                <th>Supplier</th>
                <th>Date</th>
                <th>Expected Delivery</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody id="draft-body">
            
            @foreach ($draftOrders as $draft)
                <tr>
                    <td><input type="checkbox" name="selected_draft[]" value="{{ $draft->id }}"></td>
                    <td>{{ $draft->draft_order_id }}</td>
                    <td>{{ $draft->supplier->name ?? 'Unknown' }}</td>
                    <td>{{ $draft->purchase_date }}</td>
                    <td>{{ $draft->due_date ?? 'N/A' }}</td>
                    <?php /* <td>
                        <a href="{{ route('purchase.edit', $draft->id) }}" class="action-btn edit-btn">&#9998;</a>
                    </td> */ ?>
                    <td>
                        {{-- ✅ START: ADD THIS CONDITIONAL WRAPPER --}}
                        @if(!auth()->user()->hasPermission('cashier'))
                            <a href="{{ route('purchase.edit', $draft->id) }}" class="action-btn edit-btn">&#9998;</a>
                        @endif
                        {{-- ✅ END: ADD THIS CONDITIONAL WRAPPER --}}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
    {{-- ✅ START: MODIFICATION - Add pagination links for Drafts --}}
    <div class="pagination-container">
        {{ $draftOrders->links('vendor.pagination.default') }}
    </div>
    {{-- ✅ END: MODIFICATION --}}
</div>

{{-- Confirmed Purchases --}}
<div id="tab-confirmed" class="tab-content active">
    
    <table class="invoices-table printed-invoices-table">
        <thead>
            <tr>
                <th><input type="checkbox" onclick="toggleAll(this, 'confirmed')"></th>
                <th>Invoice ID</th>
                <th>Supplier</th>
                <th>Date</th>
                <th>Amount</th>
                <th>Source</th> {{-- ✅ ADDED: New column for clarity --}}
                <th>Action</th>
            </tr>
        </thead>
        <tbody id="confirmed-body">
            @forelse ($confirmedOrders as $order)
                @php
                    // Check if the eagerly loaded 'grns' collection is not empty
                    $isGrnBased = $order->grns->isNotEmpty();
                @endphp
                <tr>
                    <td><input type="checkbox" name="selected_confirmed[]" value="{{ $order->id }}"></td>
                    <td>{{ $order->order_id }}</td>
                    <td>{{ $order->supplier->name ?? 'Unknown' }}</td>
                    <td>{{ $order->purchase_date }}</td>
                    <td>{{ number_format($order->subtotal + $order->cash_discount, 2) }}</td>
                    <td>
                        {{-- ✅ ADDED: Display the source based on the check --}}
                        @if($isGrnBased)
                            <span class="badge grn">GRN</span>
                        @else
                            <span class="badge manual">Manual</span>
                        @endif
                    </td>
                    <td>
                        
                        <?php /* {{-- ✅✅✅ THE MAIN CHANGE IS HERE ✅✅✅ --}}
                        @if(!auth()->user()->hasPermission('cashier'))
                            @if($isGrnBased)
                                {{-- If it's GRN-based, show a disabled span with a helpful title --}}
                                <span class="action-btn edit-btn disabled" title="GRN-based invoices cannot be edited.">&#9998;</span>
                            @else
                                {{-- Otherwise, if it's manual, show the normal edit link --}}
                                <a href="{{ route('purchase.editFinal', $order->id) }}" class="action-btn edit-btn" title="Edit">&#9998;</a>
                            @endif
                        @endif */ ?>

                        @if(!auth()->user()->hasPermission('cashier'))
                            {{-- ✅ 2. THIS IS THE MAIN BUTTON LOGIC CHANGE --}}
                            @if($isGrnBased)
                                {{-- If it's GRN-based, show the new modal-triggering edit button --}}
                                <button type="button" class="action-btn edit-btn edit-grn-payment-btn"
                                        title="Edit Payment Details"
                                        data-order-id="{{ $order->id }}"
                                        data-order-total="{{ number_format($order->subtotal + $order->cash_discount, 2, '.', '') }}"
                                        data-cash-discount="{{ number_format($order->cash_discount, 2, '.', '') }}"
                                        data-paid-amount="{{ number_format($order->paymentRecord->paid_amount ?? 0, 2, '.', '') }}"
                                        data-bank-account-id="{{ $order->bankTransaction->bank_account_id ?? '' }}"
                                        data-reference-id="{{ $order->bankTransaction->reference ?? '' }}"
                                        data-is-bank-payment="{{ (isset($order->bankTransaction) && $order->bankTransaction->bank_account_id && optional($order->bankTransaction->account)->name !== 'Cash') ? 'true' : 'false' }}">
                                    &#9998;
                                </button>
                            @else
                                {{-- Otherwise, if it's manual, show the normal edit link --}}
                                <a href="{{ route('purchase.editFinal', $order->id) }}" class="action-btn edit-btn" title="Edit">&#9998;</a>
                            @endif
                        @endif
                        
                        {{-- ✅ END: CONDITIONAL EDIT BUTTON LOGIC --}}
                        <a href="{{ route('purchase.preview', $order->id) }}" class="view-btn">View</a> 
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">No finalized invoices found.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- ✅ START: MODIFICATION - Add pagination links for Confirmed Orders --}}
    <div class="pagination-container">
        {{ $confirmedOrders->links('vendor.pagination.default') }}
    </div>
    {{-- ✅ END: MODIFICATION --}}
</div>

<form id="delete-form" method="POST" action="{{ route('purchase.bulkDelete') }}" style="display:none;">
    @csrf
    @method('DELETE')
    <input type="hidden" name="draft_ids" id="delete-draft-ids">
    <input type="hidden" name="confirmed_ids" id="delete-confirmed-ids">
</form>

</div>

{{-- ✅ 3. ADD THE PAYMENT EDIT MODAL HTML --}}
<div id="payment-edit-modal" class="payment-edit-modal-overlay">
    <div class="payment-edit-modal-content">
        <div class="payment-edit-modal-header">
            <h3>Edit Payment Details</h3>
            <button type="button" class="payment-edit-close-modal" id="close-payment-modal">&times;</button>
        </div>

        <form id="payment-edit-form" method="POST">
            @csrf
            @method('PUT')

            <div class="payment-edit-invoice-total">
                Invoice Total: {{ $currencySymbol ?? '$' }}. <span id="modal-invoice-total">0.00</span>
            </div>

            <div class="payment-edit-modal-body">
                <div class="modal-row">
                    <label>Discount</label>
                    <input type="number" name="summary_discount" id="modal_summary_discount" placeholder="0" min="0" step="0.01">
                </div>
                <div class="modal-row">
                    <label>Subtotal</label>
                    <input type="text" name="summary_subtotal" id="modal_summary_subtotal" readonly>
                </div>
                <div class="modal-row">
                    <label>Cash Paid</label>
                    <input type="number" name="summary_cash" id="modal_summary_cash" placeholder="0" min="0" step="0.01">
                </div>
                <div class="modal-row">
                    <label>Balance</label>
                    <input type="text" name="summary_balance" id="modal_summary_balance" readonly>
                </div>
                <div class="modal-row toggle-switch-container">
                    <label for="pay-via-bank-toggle">Pay via Bank</label>
                    <label class="toggle-switch">
                        <input type="checkbox" id="pay-via-bank-toggle">
                        <span class="slider"></span>
                    </label>
                </div>
                
                <div id="bank-payment-details" style="display: none;">
                    <div class="modal-row">
                        <label>Bank Account</label>
                        <select name="bank_account_id" id="modal_bank_account_id">
                            <option value="">Select a bank...</option>
                            @foreach($bankAccounts as $account)
                                <option value="{{ $account->id }}">{{ $account->name }} ({{ $account->account_type }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="modal-row">
                        <label>Reference ID</label>
                        <input type="text" name="reference_id" id="modal_reference_id" placeholder="Cheque No / Ref ID">
                    </div>
                </div>

                <div class="payment-edit-modal-actions">
                    <button type="submit" class="btn primary">Update Payment</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function switchTab(tabName) {
        document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
        document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));

        document.querySelector(`.tab-btn[onclick="switchTab('${tabName}')"]`).classList.add('active');
        document.querySelector(`#tab-${tabName}`).classList.add('active');
    }

    function toggleAll(checkbox, type) {
        const checkboxes = document.querySelectorAll(`#${type === 'draft' ? 'draft-body' : 'confirmed-body'} input[type="checkbox"]`);
        checkboxes.forEach(cb => cb.checked = checkbox.checked);
    }

   

    function prepareDelete() {
    const draftChecked = Array.from(document.querySelectorAll('input[name="selected_draft[]"]:checked')).map(cb => cb.value);
    const confirmedChecked = Array.from(document.querySelectorAll('input[name="selected_confirmed[]"]:checked')).map(cb => cb.value);

    if (draftChecked.length === 0 && confirmedChecked.length === 0) {
        const alertBox = document.getElementById('alert-box');
        alertBox.textContent = 'No items selected.';
        alertBox.style.display = 'block';
        setTimeout(() => alertBox.style.display = 'none', 3000);
        return;
    }

    // Store IDs into hidden inputs as JSON arrays
    document.getElementById('delete-draft-ids').value = JSON.stringify(draftChecked);
    document.getElementById('delete-confirmed-ids').value = JSON.stringify(confirmedChecked);

    // Show modal
    document.getElementById('deleteModal').classList.add('show-modal');
}

function closeDeleteModal() {
    document.getElementById('deleteModal').classList.remove('show-modal');
}

function confirmDelete() {
    document.getElementById('delete-form').submit();
}


// ✅ 4. ADD THE NEW JAVASCRIPT FOR THE MODAL
    document.addEventListener('DOMContentLoaded', function() {
        const modal = document.getElementById('payment-edit-modal');
        if (!modal) return;

        const form = document.getElementById('payment-edit-form');
        const openButtons = document.querySelectorAll('.edit-grn-payment-btn');
        const closeButton = document.getElementById('close-payment-modal');

        // Form fields
        const totalDisplay = document.getElementById('modal-invoice-total');
        const discountInput = document.getElementById('modal_summary_discount');
        const subtotalInput = document.getElementById('modal_summary_subtotal');
        const cashInput = document.getElementById('modal_summary_cash');
        const balanceInput = document.getElementById('modal_summary_balance');
        const bankToggle = document.getElementById('pay-via-bank-toggle');
        const bankDetails = document.getElementById('bank-payment-details');
        const bankAccountSelect = document.getElementById('modal_bank_account_id');
        const referenceInput = document.getElementById('modal_reference_id');

        let invoiceTotal = 0;

        function calculateSummary() {
            const discount = parseFloat(discountInput.value) || 0;
            const cash = parseFloat(cashInput.value) || 0;
            
            const subtotal = invoiceTotal - discount;
            const balance = subtotal - cash;

            subtotalInput.value = subtotal.toFixed(2);
            balanceInput.value = balance.toFixed(2);
        }

        openButtons.forEach(button => {
            button.addEventListener('click', function() {
                const data = this.dataset;
                
                // Set form action
                const orderId = data.orderId;
                const url = `{{ url('/purchase') }}/${orderId}/update-payment`;
                form.action = url;

                // Populate fields
                invoiceTotal = parseFloat(data.orderTotal) || 0;
                totalDisplay.textContent = invoiceTotal.toFixed(2);
                discountInput.value = data.cashDiscount;
                cashInput.value = data.paidAmount;
                bankAccountSelect.value = data.bankAccountId;
                referenceInput.value = data.referenceId;

                // Handle bank toggle
                const isBankPayment = data.isBankPayment === 'true';
                bankToggle.checked = isBankPayment;
                bankDetails.style.display = isBankPayment ? 'block' : 'none';

                // Initial calculation
                calculateSummary();

                // Show modal
                modal.classList.add('show');
            });
        });

        function closeModal() {
            modal.classList.remove('show');
        }

        closeButton.addEventListener('click', closeModal);
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                closeModal();
            }
        });

        // Add event listeners for calculations
        discountInput.addEventListener('input', calculateSummary);
        cashInput.addEventListener('input', calculateSummary);

        bankToggle.addEventListener('change', function() {
            bankDetails.style.display = this.checked ? 'block' : 'none';
            if (!this.checked) {
                // Clear bank details if unchecked
                bankAccountSelect.value = '';
                referenceInput.value = '';
            }
        });
    });

</script>
@endpush