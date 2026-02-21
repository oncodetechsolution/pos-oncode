@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/account-summary.css') }}">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
@endpush

@section('content')
<!-- Content -->
            <div class="content">
                <!-- Tab Navigation -->
                <div class="tab-navigation">
                    <button class="tab-button active" onclick="switchTab('bank')">Bank Summary</button>
                    <button class="tab-button" onclick="switchTab('expenses')">Expenses Summary</button>
                </div>

                <!-- Tab Content -->
                <div class="tab-content">
                    <!-- Bank Summary Tab -->
                    <div id="bank-tab" class="tab-panel active">
                        <div class="section-header">
                            <h2 class="section-title">Bank Accounts Overview</h2>
                            <button class="btn btn-primary" onclick="openAddBankModal()">
                                +  Add Bank Account
                            </button>
                        </div>

                        <!-- Add Bank Account Modal -->
                    <div class="modal" id="bankAccountModal">
                        <div class="modal-content">
                            <span class="close">&times;</span>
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
                                        <option value="Current Account">Current Account</option>
                                        <option value="Savings Account">Savings Account</option>
                                        <option value="Fixed Deposit">Fixed Deposit</option>
                                        <option value="Credit Account">Credit Account</option>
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

                      <!-- Bank Cards -->
                        <div class="bank-cards">
                            @foreach($bankAccounts as $account)
                            <div class="bank-card">
                                <div class="bank-name">{{ $account->name }}</div>
                                <div class="account-number">{{ $account->account_number }}</div>
                                <div class="balance-label">Available Balance:</div>
                                <div class="balance">{{ $currencySymbol }} {{ number_format($account->available_balance  * $currencyRate, 2) }}</div>
                                <div class="balance-label">{{ $account->account_type }}</div>
                            </div>
                            @endforeach
                        </div>
                        <!-- Recent Transactions -->
                        <div class="section-header">
                            <h3 class="section-title">Recent Bank Transactions</h3>
                            <button class="btn btn-primary" onclick="openAddTransactionModal()">
                                +  Add Transaction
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
                                @foreach($transactions as $transaction)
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
                                            <button class="action-btn edit-transaction" 
                                                    data-transaction='@json($transaction)'>✏️</button>
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="modal" id="transactionModal">
                        <div class="modal-content">
                            <span class="close">&times;</span>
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
                                
                                <div class="form-group">
                                    <label for="type">Type</label>
                                    <select class="form-control" id="type" name="type" required>
                                        <option value="credit">Credit</option>
                                        <option value="debit">Debit</option>
                                    
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label for="description">Description</label>
                                    <input type="text" class="form-control" id="description" name="description" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="amount">Amount ({{ $currencySymbol }})</label>
                                    <input type="number" step="0.01" class="form-control" id="amount" name="amount" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="status">Status</label>
                                    <select class="form-control" id="status" name="status" required>
                                        <option value="pending">Pending</option>
                                        <option value="completed">Completed</option>
                                        <option value="failed">Failed</option>
                                        <option value="reconciled">Reconciled</option>
                                    </select>
                                </div>
                                
                                <button type="submit" class="btn btn-primary">Save Transaction</button>
                            </form>
                        </div>
                    </div>

                    <!-- Expenses Summary Tab -->
                    <div id="expenses-tab" class="tab-panel">
                        
                        <div class="section-header">
                            <h2 class="section-title">Extra Expenses</h2>
                            <button class="btn btn-primary" onclick="openAddExpenseModal()">
                                +  Add Extra Expenses
                            </button>
                        </div>

                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Type</th>
                                    <th>Description</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                           <tbody>
                                @foreach($expenses as $expense)
                                <tr>
                                    <td>{{ $expense->expense_date->format('Y-m-d') }}</td>
                                    <td>{{ $expense->category }}</td>
                                    <td>{{ $expense->description }}</td>
                                    <td class="amount">{{ $currencySymbol }} {{ number_format($expense->amount * $currencyRate, 2) }}</td>
                                    <td>
                                        <span class="status-badge status-{{ $expense->status }}">
                                            {{ ucfirst($expense->status) }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="action-btn edit-expense" 
                                                    data-expense='@json($expense)'>✏️</button>
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>

                        <!-- Expense Categories Section -->
                        <div class="section-header mt-4">
                            <h3 class="section-title">Expense Categories</h3>
                        </div>

                        <?php /*
                        <form method="POST" action="{{ route('expenses.categories.store') }}" class="form-inline mb-3">
                            @csrf
                            <div class="form-group" style="display: flex; gap: 10px;">
                                <input type="text" name="name" class="form-control" placeholder="Add New Category" required>
                                <button type="submit" class="btn btn-primary">Add</button>
                            </div>
                        </form>*/?>

                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Category</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach(\App\Models\ExpenseCategory::all() as $category)
                                <tr>
                                    <td>{{ $category->id }}</td>
                                    <td>{{ $category->name }}</td>
                                    <td>
                                        <form method="POST" action="{{ route('expenses.categories.delete', $category->id) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-danger btn-sm" onclick="return confirm('Delete this category?')"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>

                    </div>
                </div>
            </div>



            <div class="modal" id="expenseModal">
            <div class="modal-content">
                <span class="close">&times;</span>
                <h2 id="expenseModalTitle">Add New Expense</h2>
                <form id="expenseForm">
                    @csrf
                    <input type="hidden" id="expenseId" name="id">
                    
                    <?php /*<div class="form-group">
                        <label for="category_id">Category</label>
                        {{--<input  type="text" class="form-control" id="category" name="category" required>--}}
                        <select class="form-control" id="category" name="category" required>
                            <option value="">Select Category</option>
                            @foreach(\App\Models\ExpenseCategory::all() as $cat)
                                <option value="{{ $cat->name }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div> */?>
                    <div class="form-group">
                        <label for="category">Category</label>
                        <select class="form-control" id="category" name="category" required>
                            <option value="">Select Category</option>
                            @foreach(\App\Models\ExpenseCategory::all() as $cat)
                                <option value="{{ $cat->name }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>

                        <a href="#" class="add-category-link" onclick="event.preventDefault(); toggleNewCategoryForm()">Add New Category</a>

                        <div id="newCategoryForm" style="display:none; margin-top:10px;">
                            <input type="text" id="newCategoryName" class="form-control" placeholder="Enter new category" />
                            <button type="button" class="btn btn-sm btn-success mt-1" onclick="submitNewCategory()">Save</button>
                        </div>
                    </div>

                    
                    <div class="form-group">
                        <label for="expense_date">Date</label>
                        <input type="date" class="form-control" id="expense_date" name="expense_date" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <input type="text" class="form-control" id="description" name="description" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="amount">Amount ({{ $currencySymbol }})</label>
                        <input type="number" step="0.01" class="form-control" id="amount" name="amount" required>
                    </div>

                    <!-- Payment Method Dropdown (REPLACES the old text input) -->
                    <div class="form-group">
                        <label for="payment_method">Payment Method</label>
                        <select class="form-control" id="payment_method" name="payment_method" required>
                            <option value="Cash">Cash</option>
                            {{-- Assuming $bankAccounts is passed to this view --}}
                            @foreach($bankAccounts as $account)
                                <option value="{{ $account->name }}">
                                    {{ $account->name }} (Available: {{ number_format($account->available_balance, 2) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- NEW: Reference ID Field -->
                    <div class="form-group">
                        <label for="reference_id">Cheque No/Reference ID (Optional)</label>
                        <input type="text" class="form-control" id="reference_id" name="reference_id">
                    </div>
                            
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select class="form-control" id="status" name="status" required>
                            <option value="paid">Paid</option>
                            <option value="pending">Pending</option>
                            <option value="approved">Approved</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </div>
                    
                    <?php /*
                    <div class="form-group">
                        <label for="payment_method">Payment Method</label>
                        <input type="text" class="form-control" id="payment_method" name="payment_method" value="Cash">
                    </div>*/?>
                    
                    <button type="submit" class="btn btn-primary">Save Expense</button>
                </form>
            </div>
       </div>




@endsection

@push('scripts')
<script>
   // Tab switching functionality
        function switchTab(tabName) {
            // Hide all tab panels
            document.querySelectorAll('.tab-panel').forEach(panel => {
                panel.classList.remove('active');
            });
            
            // Remove active class from all tab buttons
            document.querySelectorAll('.tab-button').forEach(button => {
                button.classList.remove('active');
            });
            
            // Show selected tab panel
            document.getElementById(tabName + '-tab').classList.add('active');
            
            // Add active class to clicked button
            event.target.classList.add('active');
        }

        // Modal functions (placeholders for future implementation)
        function openAddBankModal() {
            alert('Add Bank Account modal would open here');
        }

        function openAddTransactionModal() {
            alert('Add Transaction modal would open here');
        }

        function openAddExpenseModal() {
            alert('Add Expense modal would open here');
        }

        // Search functionality
        document.querySelector('.search-input').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const activeTab = document.querySelector('.tab-panel.active');
            const rows = activeTab.querySelectorAll('.data-table tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });

// Modal handling
const transactionModal = document.getElementById('transactionModal');
const expenseModal = document.getElementById('expenseModal');

function openTransactionModal(transaction = null) {
    const form = document.getElementById('transactionForm');
    const title = document.getElementById('transactionModalTitle');
    
    if (transaction) {
        title.textContent = 'Edit Transaction';
        document.getElementById('transactionId').value = transaction.id;
        document.getElementById('bank_account_id').value = transaction.bank_account_id;
        document.getElementById('transaction_date').value = transaction.transaction_date;
        document.getElementById('type').value = transaction.type;
        document.getElementById('description').value = transaction.description;
        document.getElementById('amount').value = transaction.amount;
        document.getElementById('status').value = transaction.status;
    } else {
        title.textContent = 'Add New Transaction';
        form.reset();
    }
    
    transactionModal.style.display = 'block';
}



// function openExpenseModal(expense = null) {
//     const form = document.getElementById('expenseForm');
//     const title = document.getElementById('expenseModalTitle');

//     if (expense) {
//         title.textContent = 'Edit Expense';
//         document.getElementById('expenseId').value = expense.id || '';
//         document.getElementById('category').value = expense.category || '';

//         // ✅ Proper local date format (fix 1-day-off bug)
//         const dateObj = new Date(expense.expense_date);
//         const year = dateObj.getFullYear();
//         const month = String(dateObj.getMonth() + 1).padStart(2, '0');
//         const day = String(dateObj.getDate()).padStart(2, '0');
//         document.getElementById('expense_date').value = `${year}-${month}-${day}`;

//         document.getElementById('description').value = expense.description || '';
//         document.getElementById('amount').value = expense.amount || '';

//         // ✅ Force lowercase for value match
//         document.getElementById('status').value = expense.status?.toLowerCase() || 'pending';
//         document.getElementById('payment_method').value = expense.payment_method || 'Cash';

//     } else {
//         title.textContent = 'Add New Expense';
//         form.reset();

//         const today = new Date();
//         const yyyy = today.getFullYear();
//         const mm = String(today.getMonth() + 1).padStart(2, '0');
//         const dd = String(today.getDate()).padStart(2, '0');
//         document.getElementById('expense_date').value = `${yyyy}-${mm}-${dd}`;
//         document.getElementById('payment_method').value = 'Cash';
//     }

//     expenseModal.style.display = 'block';
// }

// Find this function in your <script> tag
function openExpenseModal(expense = null) {
    const form = document.getElementById('expenseForm');
    const title = document.getElementById('expenseModalTitle');

    if (expense) {
        title.textContent = 'Edit Expense';
        document.getElementById('expenseId').value = expense.id || '';
        document.getElementById('category').value = expense.category || '';

        const dateObj = new Date(expense.expense_date);
        const year = dateObj.getFullYear();
        const month = String(dateObj.getMonth() + 1).padStart(2, '0');
        const day = String(dateObj.getDate()).padStart(2, '0');
        document.getElementById('expense_date').value = `${year}-${month}-${day}`;

        document.getElementById('description').value = expense.description || '';
        document.getElementById('amount').value = expense.amount || '';
        document.getElementById('status').value = expense.status?.toLowerCase() || 'pending';
        
        // <-- UPDATED/NEW LINES -->
        document.getElementById('payment_method').value = expense.payment_method || 'Cash';
        document.getElementById('reference_id').value = expense.reference_id || ''; // Populate the new field

    } else {
        title.textContent = 'Add New Expense';
        form.reset(); // reset() will handle clearing most fields

        const today = new Date();
        const yyyy = today.getFullYear();
        const mm = String(today.getMonth() + 1).padStart(2, '0');
        const dd = String(today.getDate()).padStart(2, '0');
        document.getElementById('expense_date').value = `${yyyy}-${mm}-${dd}`;
        
        // <-- UPDATED/NEW LINES -->
        document.getElementById('payment_method').value = 'Cash'; // Set default for dropdown
        document.getElementById('reference_id').value = ''; // Ensure it's empty
    }

    expenseModal.style.display = 'block';
}


// Close modals when clicking X
document.querySelectorAll('.close').forEach(closeBtn => {
    closeBtn.addEventListener('click', function() {
        this.closest('.modal').style.display = 'none';
    });
});

// Close modals when clicking outside
window.addEventListener('click', function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
    }
});

// Form submissions
document.getElementById('transactionForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const transactionId = formData.get('id');
    const url = transactionId ? `/bank-transactions/${transactionId}` : '/bank-transactions';
    const method = transactionId ? 'PUT' : 'POST';
    
    // Add this line for Laravel method spoofing
    if (method === 'PUT') {
        formData.append('_method', 'PUT');
    }
    
    fetch(url, {
        method: 'POST', // Always use POST when spoofing methods
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            return response.json().then(err => { throw err; });
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            alert(data.message);
            transactionModal.style.display = 'none';
            window.location.reload();
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert(error.message || 'An error occurred');
    });
});

document.getElementById('expenseForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const expenseId = formData.get('id');
    const url = expenseId ? `/expenses/${expenseId}` : '/expenses';
    const method = expenseId ? 'PUT' : 'POST';
    
    if (method === 'PUT') {
        formData.append('_method', 'PUT');
    }
    
    fetch(url, {
        method: 'POST', // Always use POST when spoofing methods
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            return response.json().then(err => { throw err; });
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            alert(data.message);
            expenseModal.style.display = 'none';
            window.location.reload();
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert(error.message || 'An error occurred');
    });
});

// Update your existing button click handlers
function openAddTransactionModal() {
    openTransactionModal();
}

function openAddExpenseModal() {
    openExpenseModal();
}

// Edit buttons in tables
document.querySelectorAll('.edit-transaction').forEach(btn => {
    btn.addEventListener('click', function() {
        const transaction = JSON.parse(this.dataset.transaction);
        openTransactionModal(transaction);
    });
});

document.querySelectorAll('.edit-expense').forEach(btn => {
    btn.addEventListener('click', function() {
        const expense = JSON.parse(this.dataset.expense);
        openExpenseModal(expense);
    });
});

// Bank Account Modal Handling
const bankAccountModal = document.getElementById('bankAccountModal');

function openAddBankModal() {
    document.getElementById('bankAccountModalTitle').textContent = 'Add New Bank Account';
    document.getElementById('bankAccountForm').reset();
    bankAccountModal.style.display = 'block';
}

// Close modal when clicking X
document.querySelectorAll('.close').forEach(closeBtn => {
    closeBtn.addEventListener('click', function() {
        this.closest('.modal').style.display = 'none';
    });
});

// Form submission for bank account
document.getElementById('bankAccountForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    
    fetch('/bank-accounts', {
        method: 'POST',
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(data.message);
            bankAccountModal.style.display = 'none';
            window.location.reload();
        } else if (data.errors) {
            alert(Object.values(data.errors).join('\n'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred. Please try again.');
    });
});

//add expense category

function toggleNewCategoryForm() {
    const form = document.getElementById('newCategoryForm');
    form.style.display = form.style.display === 'none' ? 'block' : 'none';
}

function submitNewCategory() {
    const name = document.getElementById('newCategoryName').value;
    if (!name) {
        alert("Please enter a category name.");
        return;
    }

    fetch("{{ route('expenses.categories.store') }}", {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
            "X-CSRF-TOKEN": "{{ csrf_token() }}",
            "X-Requested-With": "XMLHttpRequest"
        },
        body: JSON.stringify({ name })
    })
    // .then(response => response.json())
    .then(async response => {
        const contentType = response.headers.get("content-type");
        if (!response.ok) throw new Error("Server error");

        if (contentType && contentType.includes("application/json")) {
            return response.json();
        } else {
            const text = await response.text();
            throw new Error("Expected JSON, got HTML: " + text.slice(0, 100));
        }
    })

    .then(data => {
        if (data.success || data.message?.includes("success")) {
            // Add new option to the dropdown
            const categorySelect = document.getElementById("category");
            const option = document.createElement("option");
            option.value = name;
            option.text = name;
            option.selected = true;
            categorySelect.appendChild(option);

            // Reset form
            document.getElementById('newCategoryName').value = '';
            toggleNewCategoryForm();

            alert("Category added successfully.");
        } else {
            alert("Failed to add category. It may already exist.");
        }
    })
    .catch(error => {
        console.error("Error adding category:", error);
        alert("Something went wrong.");
    });
}


    
</script>
@endpush
