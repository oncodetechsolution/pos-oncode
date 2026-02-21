@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/account-summary.css') }}">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
@endpush

@section('content')
<div class="content">
    <!-- Bank Summary Content -->
    <div class="section-header">
        <h2 class="section-title">Bank Accounts Overview</h2>
        <button class="btn btn-primary" onclick="openAddBankModal()">
            + Add Bank Account
        </button>
    </div>

    <!-- Bank Cards -->
    <div class="bank-cards">
        @forelse($bankAccounts as $account)
        <div class="bank-card">
            <div class="bank-name">{{ $account->name }}</div>
            <div class="account-number">{{ $account->account_number }}</div>
            <div class="balance-label">Available Balance:</div>
            <div class="balance">{{ $currencySymbol }} {{ number_format($account->available_balance * $currencyRate, 2) }}</div>
            <div class="balance-label">{{ $account->account_type }}</div>
        </div>
        @empty
            <p>No bank accounts found.</p>
        @endforelse
    </div>

    <!-- Bank Cards Pagination -->
    <div class="pagination-container">
        {{ $bankAccounts->links('pagination::default') }}
    </div>

    <!-- Recent Transactions -->
    <div class="section-header">
        <h3 class="section-title">Recent Bank Transactions</h3>
        <button class="btn btn-primary" onclick="openAddTransactionModal()">
            + Add Transaction
        </button>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Type</th>
                <th>Description</th>
                <th>Amount</th>
                <th>Balance</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transactions as $transaction)
            <tr>
                <td>{{ $transaction->transaction_date->format('Y-m-d') }}</td>
                <td>{{ ucfirst($transaction->type) }}</td>
                <td>{{ $transaction->description }}</td>
                <td class="amount {{ $transaction->amount > 0 ? 'positive' : 'negative' }}">
                    {{ $currencySymbol }} {{ number_format(abs($transaction->amount) * $currencyRate, 2) }}
                </td>
                <td class="amount">{{ $currencySymbol }} {{ number_format($transaction->balance * $currencyRate, 2) }}</td>
                <td>
                    <span class="status-badge status-{{ $transaction->status }}">
                        {{ ucfirst($transaction->status) }}
                    </span>
                </td>
                <td>
                    <div class="action-buttons">
                        <button class="action-btn edit-transaction" data-transaction='@json($transaction)'>✏️</button>
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="7" style="text-align: center; padding: 20px;">No transactions found.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Transactions Table Pagination -->
    <div class="pagination-container">
        {{ $transactions->links('pagination::default') }}
    </div>

    <!-- Add Bank Account Modal -->
    <div class="modal" id="bankAccountModal">
        <div class="modal-content">
            <span class="close">×</span>
            <h2 id="bankAccountModalTitle">Add New Bank Account</h2>
            <form id="bankAccountForm">
                @csrf
                <div class="form-group">
                    <label for="bank_name">Bank Name</label>
                    <input type="text" class="form-control" id="bank_name" name="name" required>
                </div>
                <div class="form-group">
                    <label for="account_number">Account Number</label>
                    <input type="text" class="form-control" id="account_number" name="account_number" required>
                </div>
                <div class="form-group">
                    <label for="account_type">Account Type</label>
                    <select class="form-control" id="account_type" name="account_type" required>
                        <option value="Savings Account">Savings Account</option>
                        <option value="Fixed Deposit">Fixed Deposit</option>
                        <option value="Credit Account">Credit Account</option>
                        <option value="Cash Account">Cash Account</option>
                        <option value="Current Account">Current Account</option>


                    </select>
                </div>
                <div class="form-group">
                    <label for="opening_balance">Opening Balance ({{ $currencySymbol }})</label>
                    <input type="number" step="0.01" class="form-control" id="opening_balance" name="opening_balance" required>
                </div>
                <div class="form-group">
                    <label for="description">Description (Optional)</label>
                    <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                </div>
                <button type="submit" class="btn btn-primary" id="bankAccountSubmitBtn">
                    Save Account
                    <span class="loading-spinner" id="bankAccountSpinner"></span>
                </button>
            </form>
        </div>
    </div>

    <!-- Add/Edit Transaction Modal -->
    <div class="modal" id="transactionModal">
        <div class="modal-content">
            <span class="close">×</span>
            <h2 id="transactionModalTitle">Add New Transaction</h2>
            <form id="transactionForm">
                @csrf
                <input type="hidden" id="transactionId" name="id">
                <div class="form-group">
                    <label for="bank_account_id">Bank Account</label>
                    <select class="form-control" id="bank_account_id" name="bank_account_id" required>
                        <option value="">Select Account</option>
                        @foreach($bankAccounts as $account)
                            <option value="{{ $account->id }}">{{ $account->name }} ({{ $account->account_number }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label for="transaction_date">Date</label>
                    <input type="date" class="form-control" id="transaction_date" name="transaction_date" required>
                </div>
                <?php /*<div class="form-group">
                    <label for="type">Type</label>
                    <select class="form-control" id="type" name="type" required>
                        <option value="credit">Credit</option>
                        <option value="debit">Debit</option>
                    </select>
                </div> */ ?>
                <div class="form-group">
                    <label>Type</label>
                    <div class="radio-group">
                        <div class="radio-option">
                            <input type="radio" id="type_debit" name="type" value="debit" checked>
                            <label for="type_debit">Debit (Cash inflow)</label>
                        </div>
                        <div class="radio-option">
                            <input type="radio" id="type_credit" name="type" value="credit">
                            <label for="type_credit">Credit (Cash outflow)</label>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="description">Description</label>
                    <input type="text" class="form-control" id="description" name="description" required>
                </div>
                <div class="form-group">
                    <label for="reference">Cheque No/Reference ID (Optional)</label>
                    <input type="text" class="form-control" id="reference" name="reference">
                </div>
                <div class="form-group">
                    <label for="amount">Amount ({{ $currencySymbol }})</label>
                    <input type="number" step="0.01" class="form-control" id="amount" name="amount" required>
                </div>
                <div class="form-group">
                    <label for="status">Status</label>
                    <select class="form-control" id="status" name="status" required>
                        <option value="completed">Completed</option>
                        <option value="pending">Pending</option>
                        <option value="failed">Failed</option>
                        <option value="reconciled">Reconciled</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Save Transaction</button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Modal handling
    const bankAccountModal = document.getElementById('bankAccountModal');
    const transactionModal = document.getElementById('transactionModal');

    // Generic function to open a modal
    function openModal(modal) {
        modal.style.display = 'block';
    }

    // Generic function to close a modal
    function closeModal(modal) {
        modal.style.display = 'none';
    }

    // --- Bank Account Modal ---
    window.openAddBankModal = function() {
        document.getElementById('bankAccountModalTitle').textContent = 'Add New Bank Account';
        document.getElementById('bankAccountForm').reset();
        openModal(bankAccountModal);
    }

    // --- Transaction Modal ---
    window.openAddTransactionModal = function() {
        openTransactionModal(); // Call with no args for 'add' mode
    }

    
    // ✅ REPLACEMENT for the 'openTransactionModal' function
window.openTransactionModal = function(transaction = null) {
    const form = document.getElementById('transactionForm');
    const title = document.getElementById('transactionModalTitle');

    if (transaction) {
        // --- EDIT MODE ---
        // This block now ONLY handles populating the form for editing.
        title.textContent = 'Edit Transaction';

        // 1. Populate all fields directly from the transaction object.
        document.getElementById('transactionId').value = transaction.id;
        document.getElementById('bank_account_id').value = transaction.bank_account_id;
        document.getElementById('description').value = transaction.description;
        document.getElementById('amount').value = Math.abs(transaction.amount);
        document.getElementById('status').value = transaction.status;
        document.getElementById('reference').value = transaction.reference || '';

        // 2. Set the date value correctly.
        // The date from Laravel is already in the correct YYYY-MM-DD format after the split.
        document.getElementById('transaction_date').value = '';

        // 3. Set the radio button correctly.
        const typeValue = transaction.type;
        const radioToCheck = document.querySelector(`input[name="type"][value="${typeValue}"]`);
        if (radioToCheck) {
            radioToCheck.checked = true;
        }

    } else {
        // --- ADD MODE ---
        // This block now ONLY handles resetting the form and setting defaults.
        title.textContent = 'Add New Transaction';

        // 1. Reset the form to its default HTML state.
        form.reset();
        document.getElementById('transactionId').value = '';

        // 2. Apply our specific defaults.
        document.getElementById('status').value = 'completed';
        document.querySelector('input[name="type"][value="debit"]').checked = true;

        // 3. Set the date using the timezone-safe method.
        const today = new Date();
        const year = today.getFullYear();
        const month = String(today.getMonth() + 1).padStart(2, '0'); // Months are 0-indexed
        const day = String(today.getDate()).padStart(2, '0');
        const formattedDate = `${year}-${month}-${day}`;
        
        document.getElementById('transaction_date').value = '';
    }

    // Finally, open the modal regardless of the mode.
    openModal(transactionModal);
}

    // --- Event Listeners ---
    // Close modals when clicking X
    document.querySelectorAll('.close').forEach(closeBtn => {
        closeBtn.addEventListener('click', function() {
            closeModal(this.closest('.modal'));
        });
    });

    // Close modals when clicking outside
    window.addEventListener('click', function(event) {
        if (event.target.classList.contains('modal')) {
            closeModal(event.target);
        }
    });

    // Edit buttons in tables
    document.querySelectorAll('.edit-transaction').forEach(btn => {
        btn.addEventListener('click', function() {
            const transaction = JSON.parse(this.dataset.transaction);
            openTransactionModal(transaction);
        });
    });

    // --- Form Submissions ---
    // Bank Account Form
    document.getElementById('bankAccountForm').addEventListener('submit', function(e) {
        e.preventDefault();
        fetch('/bank-accounts', {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: new FormData(this)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                window.location.reload();
            } else if (data.errors) {
                alert(Object.values(data.errors).join('\n'));
            }
        }).catch(error => console.error('Error:', error));
    });

    // Transaction Form
    document.getElementById('transactionForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        const transactionId = formData.get('id');
        const url = transactionId ? `/bank-transactions/${transactionId}` : '/bank-transactions';
        const method = transactionId ? 'PUT' : 'POST';

        if (method === 'PUT') formData.append('_method', 'PUT');

        fetch(url, {
            method: 'POST', // Always POST for forms
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: formData
        })
        .then(response => response.json().then(data => ({ ok: response.ok, data })))
        .then(({ ok, data }) => {
            if (ok) {
                alert(data.message);
                window.location.reload();
            } else {
                throw new Error(data.message || 'An error occurred');
            }
        }).catch(error => alert(error.message));
    });
});
</script>
@endpush