@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/billing-history.css') }}">

@endpush

@section('content')

@if(session('success'))
    <div class="alert-box" style="display: block; background-color: #d4edda; color: #155724; border-color: #c3e6cb;">
        {{ session('success') }}
    </div>
@endif

@if(session('error'))
    <div class="alert-box" style="display: block;">
        {{ session('error') }}
    </div>
@endif

{{-- Alert Box --}}
<div id="alert-box" class="alert-box"></div>

<div class="history-main-card"> {{-- ✅ ADD THIS WRAPPER DIV --}}
{{-- ✅ RESTRUCTURED FILTER FORM FOR LAYOUT --}}
<form method="GET" action="{{ route('invoices.billingHistory') }}">
    <div class="table-header">
        {{-- This is the left side --}}
        <div class="search-container">
            <input type="text" id="search-invoices" name="search" placeholder="Search by ID or Customer" value="{{ request('search') }}">
        </div>

        {{-- This is the right side --}}
        <div class="filter-controls">
            <div class="filter-container">
                <label for="start_date">From:</label>
                <input type="date" id="start_date" name="start_date" value="{{ request('start_date') }}">
                
                <label for="end_date">To:</label>
                <input type="date" id="end_date" name="end_date" value="{{ request('end_date') }}">
                
                <button type="submit" class="btn btn-primary">Filter</button>
                
                <a href="{{ route('invoices.billingHistory') }}" class="btn btn-secondary">Clear</a>
            </div>

            <?php /*
            {{-- ✅ START: CONDITIONAL DELETE BUTTON --}}
            @if(!auth()->user()->hasPermission('cashier'))
            <div>
                <button type="button" class="delete-button" onclick="prepareDelete()">Delete</button>
            </div>
            @endif
            {{-- ✅ END: CONDITIONAL DELETE BUTTON --}}
            */ ?>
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
    {{-- The Paginator object uses total() to get the count of ALL records, --}}
    {{-- while count() would only show the count for the current page. --}}
    <button class="tab-btn active" onclick="switchTab('printed')">
        Finalized ({{ $invoices->total() }})
    </button>
    <button class="tab-btn" onclick="switchTab('draft')">
        Drafts ({{ $draftInvoices->total() }})
    </button>
    {{-- ✅ END: MODIFICATION --}}

</div>

{{-- Draft Invoices --}}
<div id="tab-draft" class="tab-content ">
    <table class="invoices-table draft-invoices-table">
        <thead>
            <tr>
                <th><input type="checkbox" onclick="toggleAll(this, 'draft')"></th>
                <th>Invoice ID</th>
                <th>Customer Name</th>
                <th>Billing Date</th>
                <th>Due Date</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody id="draft-invoices-body">
            @forelse ($draftInvoices as $invoice)
                <tr>
                    <td><input type="checkbox" name="selected_draft[]" value="{{ $invoice->id }}"></td>
                    <td>{{ $invoice->draft_invoice_id }}</td>
                    <td>{{ $invoice->customer->name ?? 'N/A' }}</td>
                    <td>{{ $invoice->billing_date }}</td>
                    <td>{{ $invoice->due_date }}</td>
                    
                    <td>
                        {{-- ✅ START: ADD THIS CONDITIONAL WRAPPER --}}
                        @if(!auth()->user()->hasPermission('cashier'))
                            <a href="{{ route('invoices-drafts.edit', $invoice->id) }}" class="action-btn edit-btn" title="Edit">&#9998;</a>
                        @endif
                        {{-- ✅ END: ADD THIS CONDITIONAL WRAPPER --}}
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center;">No draft invoices available.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="pagination-container">
        {{-- This renders the pagination controls and preserves filter queries --}}
        {{ $draftInvoices->links('vendor.pagination.default') }}
    </div>
</div>

{{-- Printed Invoices --}}
<div id="tab-printed" class="tab-content active">
    <table class="invoices-table printed-invoices-table">
        <thead>
            <tr>
                <th><input type="checkbox" onclick="toggleAll(this, 'printed')"></th>
                <th>Invoice ID</th>
                <th>Customer Name</th>
                <th>Billing Date</th>
                <th>Due Date</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody id="printed-invoices-body">
            @forelse ($invoices as $invoice)
                <tr>
                    <td><input type="checkbox" name="selected_printed[]" value="{{ $invoice->id }}"></td>
                    <td>{{ $invoice->invoice_id }}</td>
                    <td>{{ $invoice->customer->name ?? 'N/A' }}</td>
                    <td>{{ $invoice->billing_date }}</td>
                    <td>{{ $invoice->due_date }}</td>
                    
                    <td>
                        {{-- ✅ START: CONDITIONAL EDIT BUTTON --}}
                        @if(!auth()->user()->hasPermission('cashier'))
                            <a href="{{ route('invoices.edit', $invoice->id) }}" class="action-btn edit-btn" title="Edit">&#9998;</a>
                        @endif
                        {{-- ✅ END: CONDITIONAL EDIT BUTTON --}}
                        <a href="{{ route('invoices.show', $invoice->id) }}" class="view-btn">View</a>
                    </td>

                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center;">No printed invoices available.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="pagination-container">
        {{ $invoices->links('vendor.pagination.default') }}
    </div>
</div>

<form id="delete-form" method="POST" action="{{ route('invoices.delete') }}" style="display:none;">
    @csrf
    @method('DELETE')
    <input type="hidden" name="draft_ids[]" id="delete-draft-ids">
    <input type="hidden" name="invoice_ids[]" id="delete-invoice-ids">
</form>

</div>

<script>
    let deleteIds = [];
    let isBulkDelete = false;

    document.addEventListener("DOMContentLoaded", function () {
        const input = document.getElementById("search-invoices");
        const allRows = document.querySelectorAll(".invoices-table tbody tr");

        input.addEventListener("keyup", function () {
            const filter = input.value.toLowerCase();
            allRows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(filter) ? "" : "none";
            });
        });
    });

    function switchTab(tabName) {
        document.querySelectorAll(".tab-btn").forEach(btn => btn.classList.remove("active"));
        document.querySelectorAll(".tab-content").forEach(content => content.classList.remove("active"));

        document.querySelector(`.tab-btn[onclick="switchTab('${tabName}')"]`).classList.add("active");
        document.getElementById(`tab-${tabName}`).classList.add("active");
    }

    function toggleAll(source, type) {
        const checkboxes = document.querySelectorAll(`input[name="selected_${type}[]"]`);
        checkboxes.forEach(cb => cb.checked = source.checked);
    }

    function showAlert(message) {
        const alertBox = document.getElementById('alert-box');
        alertBox.textContent = message;
        alertBox.style.display = 'block';
        setTimeout(() => {
            alertBox.style.display = 'none';
        }, 4000);
    }

    
    
    

    function prepareDelete() {
    const draftChecked = document.querySelectorAll('input[name="selected_draft[]"]:checked');
    const printedChecked = document.querySelectorAll('input[name="selected_printed[]"]:checked');

    if (draftChecked.length === 0 && printedChecked.length === 0) {
        showAlert("Nothing is selected to delete.");
    } else {
        const modal = document.getElementById('deleteModal');
        modal.classList.add('show-modal');
    }
}


    function closeDeleteModal() {
        const modal = document.getElementById('deleteModal');
        modal.classList.remove('show-modal');
    }

    function confirmDelete() {
        // Your actual delete logic here
        alert("Deleted successfully!");
        closeDeleteModal(); // Close modal after action
    }


 function confirmDelete() {
    const draftChecked = document.querySelectorAll('input[name="selected_draft[]"]:checked');
    const printedChecked = document.querySelectorAll('input[name="selected_printed[]"]:checked');

    const draftIds = Array.from(draftChecked).map(cb => cb.value);
    const invoiceIds = Array.from(printedChecked).map(cb => cb.value);

    if (draftIds.length === 0 && invoiceIds.length === 0) {
        alert("Please select at least one invoice to delete.");
        return;
    }

    // Create hidden inputs dynamically
    const form = document.getElementById("delete-form");

    // Clear any previous inputs
    form.innerHTML = `@csrf @method('DELETE')`;

    draftIds.forEach(id => {
        const input = document.createElement("input");
        input.type = "hidden";
        input.name = "draft_ids[]";
        input.value = id;
        form.appendChild(input);
    });

    invoiceIds.forEach(id => {
        const input = document.createElement("input");
        input.type = "hidden";
        input.name = "invoice_ids[]";
        input.value = id;
        form.appendChild(input);
    });

    // Submit the form
    form.submit();
}


</script>
@endsection
