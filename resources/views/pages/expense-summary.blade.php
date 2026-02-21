@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/account-summary.css') }}">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
@endpush

@section('content')
<div class="content">
    <!-- Expenses Summary Content -->
    <div class="section-header">
        <h2 class="section-title">Extra Expenses</h2>
        <button class="btn btn-primary" onclick="openAddExpenseModal()">
            + Add Extra Expenses
        </button>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Category</th>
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
                        <button class="action-btn edit-expense" data-expense='@json($expense)'>✏️</button>
                    </div>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="pagination-container" style="margin-top: 20px; display: flex; justify-content: flex-end;">
        {{ $expenses->links('pagination::default') }}
    </div>

    <!-- Expense Categories Section -->
    <div class="section-header mt-4">
        <h3 class="section-title">Expense Categories</h3>
    </div>
    <table class="data-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Category</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            @foreach($expenseCategories as $category)
            <tr>
                <td>{{ $category->id }}</td>
                <td>{{ $category->name }}</td>
                <td>
                    <form method="POST" action="{{ route('expenses.categories.delete', $category->id) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Delete this category?')"><i class="fas fa-trash"></i></button>
                    </form>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="pagination-container" style="margin-top: 20px; display: flex; justify-content: flex-end;">
        {{ $expenseCategories->links('pagination::default') }}
    </div>

    <!-- Add/Edit Expense Modal -->
    <div class="modal" id="expenseModal">
        <div class="modal-content">
            <span class="close">×</span>
            <h2 id="expenseModalTitle">Add New Expense</h2>
            <form id="expenseForm">
                @csrf
                <input type="hidden" id="expenseId" name="id">
                <div class="form-group">
                    <label for="category">Category</label>
                    <select class="form-control" id="category" name="category" required>
                        <option value="">Select Category</option>
                        @foreach($expenseCategories as $cat)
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
                <div class="form-group">
                    <label for="payment_method">Payment Method</label>
                    <select class="form-control" id="payment_method" name="payment_method" required>
                        <option value="Cash">Cash</option>
                        @foreach($bankAccounts as $account)
                            <option value="{{ $account->name }}">
                                {{ $account->name }} (Available: {{ number_format($account->available_balance, 2) }})
                            </option>
                        @endforeach
                    </select>
                </div>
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
                <button type="submit" class="btn btn-primary">Save Expense</button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Modal handling
    const expenseModal = document.getElementById('expenseModal');

    // --- Expense Modal ---
    window.openAddExpenseModal = function() {
        openExpenseModal(); // Call with no args for 'add' mode
    }

    window.openExpenseModal = function(expense = null) {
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
            document.getElementById('payment_method').value = expense.payment_method || 'Cash';
            document.getElementById('reference_id').value = expense.reference_id || '';
        } else {
            title.textContent = 'Add New Expense';
            form.reset();
            document.getElementById('expenseId').value = '';
            document.getElementById('expense_date').value = new Date().toISOString().split('T')[0];
            document.getElementById('payment_method').value = 'Cash';
            document.getElementById('reference_id').value = '';
        }
        expenseModal.style.display = 'block';
    }

    // --- Event Listeners ---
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

    // Edit buttons in tables
    document.querySelectorAll('.edit-expense').forEach(btn => {
        btn.addEventListener('click', function() {
            const expense = JSON.parse(this.dataset.expense);
            openExpenseModal(expense);
        });
    });

    // --- Form Submissions ---
    // Expense Form
    document.getElementById('expenseForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        const expenseId = formData.get('id');
        const url = expenseId ? `/expenses/${expenseId}` : '/expenses';
        const method = expenseId ? 'PUT' : 'POST';

        if (method === 'PUT') formData.append('_method', 'PUT');

        fetch(url, {
            method: 'POST',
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

    // --- Category Management ---
    window.toggleNewCategoryForm = function() {
        const form = document.getElementById('newCategoryForm');
        form.style.display = form.style.display === 'none' ? 'block' : 'none';
    }

    window.submitNewCategory = function() {
        const name = document.getElementById('newCategoryName').value;
        if (!name) return alert("Please enter a category name.");

        fetch("{{ route('expenses.categories.store') }}", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": "{{ csrf_token() }}",
                "X-Requested-With": "XMLHttpRequest"
            },
            body: JSON.stringify({ name })
        })
        .then(response => response.json().then(data => ({ ok: response.ok, data })))
        .then(({ ok, data }) => {
            if (ok) {
                const categorySelect = document.getElementById("category");
                const option = new Option(data.category.name, data.category.name, false, true);
                categorySelect.appendChild(option);
                document.getElementById('newCategoryName').value = '';
                toggleNewCategoryForm();
                alert("Category added successfully.");
            } else {
                throw new Error(data.message || 'Failed to add category.');
            }
        }).catch(error => alert(error.message));
    }
});
</script>
@endpush