@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/inventory.css') }}">
@endpush

@section('content')
<div class="inventory-container">
    {{--<h1 class="title">Customer Management</h1>--}}
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom:30px;">
        <h1 class="title">Customer Management</h1>
        <form action="{{ route('settlements.customers.show') }}" method="GET">
            <button type="submit" class="btn settlement-btn">Settlements</button>
        </form>
    </div>


    <div class="top-bar">
        <button class="btn delete-btn">Delete</button>

        <div class="dropdown">
            <button class="btn export-toggle">Export <i class="fa fa-caret-down" aria-hidden="true"></i></button>
            <div class="dropdown-menu">
                <a href="#">Export All Records</a>
                <a href="#">Export Filtered Records</a>
                <a href="#">Export Selected Records</a>
            </div>
        </div>

       <button class="btn add-btn" onclick="window.location='{{ route('customer.add') }}'">
            <i class="fas fa-plus-circle"></i> Add
        </button>
    </div>

    @if(session('success'))
        <div class="alert alert-success" style="color: green;font-size:0.8rem;margin-bottom:10px">{{ session('success') }}</div>
    @endif
    
    <table class="inventory-table">
        <thead>
            <tr>
                <th></th>
                <th>Customer ID</th>
                <th>Profile</th>
                <th>Name</th>
                <th>
                    <div class="dropdown">
                        <button class="btn filter-toggle" style="">Type <i class="fa fa-caret-down"></i></button>
                        <div class="dropdown-menu type-filter">
                            <a href="#" data-filter="All">All</a>
                            <a href="#" data-filter="retail">Retail</a>
                            <a href="#" data-filter="wholesale">Wholesale</a>
                        </div>
                    </div>
                </th>
                {{--<th>
                    <div class="dropdown">
                        <button class="btn filter-toggle" style="">Due <i class="fa fa-caret-down"></i></button>
                        <div class="dropdown-menu due-filter">
                            <a href="#" data-filter="All">All</a>
                            <a href="#" data-filter="paid">Paid</a>
                            <a href="#" data-filter="pending">Pending</a>
                        </div>
                    </div>
                </th>--}}
                <th>
                    <div class="dropdown">
                        <button class="btn filter-toggle" style="">Status <i class="fa fa-caret-down"></i></button>
                        <div class="dropdown-menu status-filter">
                            <a href="#" data-filter="All">All</a>
                            <a href="#" data-filter="active">Active</a>
                            <a href="#" data-filter="inactive">Inactive</a>
                        </div>
                    </div>
                </th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($customers as $customer)
            <tr 
                data-type="{{ $customer['type'] }}" 
                data-due="{{ $customer['due_status'] }}" 
                data-status="{{ $customer['status'] }}"
                @if($customer['due_status'] === 'pending') class="due-pending-row" @endif
            >
                <td><input type="checkbox" class="checkbox"></td>
                <td>{{ $customer['customer_id'] }}</td>
                <td>
                    <div class="image-container">
                       <?php /*<img src="{{ asset('storage/' . $customer->image) }}" alt="Profile" width="40" height="40" style="border-radius: 50%;">m*/?>
                       {{--<img src="{{ route('customers.image', $customer->id) }}" alt="Profile" width="40" height="40" style="border-radius: 50%;">--}}
                       @if($customer->image)
                            <img src="{{ route('customers.image', $customer->id) }}" alt="{{ $customer->name }}">
                        @else
                            {{-- This is the new placeholder --}}
                            <div class="image-placeholder">Image</div>
                        @endif

                    </div>
                </td>
                <td>{{ $customer['name'] }}</td>
                <td>{{ $customer['type'] }}</td>
                {{--<td>{{ $customer['due_status'] }}</td>--}}
                <td>
                    
                    <button class="status-badge {{ $customer['status'] === 'active' ? 'active' : 'inactive' }}" onclick="toggleStatus(this)">
                        {{ $customer['status'] }}
                    </button>

                </td>
                <td class="actions">
                    <a href="{{ route('customer.edit', ['id' => $customer['id']]) }}"><i class="fa fa-pencil" aria-hidden="true"></i></a>
                    <a href="{{ route('customer.view', ['id' => $customer['id']]) }}" title="View Details">
                        <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                    </a>

                </td>
                
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="pagination-container" style="margin-top: 20px; display: flex; justify-content: flex-end;">
        {{ $customers->links('pagination::default') }}
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="delete-modal">
        <div class="modal-content">
            <p>Are you sure you want to delete the selected customers?</p>
            <div class="modal-actions">
                <button class="btn cancel-btn" onclick="closeDeleteModal()">Cancel</button>
                <button class="btn confirm-delete-btn" onclick="confirmDelete()">Delete</button>
            </div>
        </div>
    </div>

    <form id="deleteForm" method="POST" action="{{ route('customer.destroy') }}" style="display: none;">
        @csrf
        <input type="hidden" name="ids" id="deleteIds">
    </form>

</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.dropdown .btn').forEach(button => {
    button.addEventListener('click', function (e) {
        e.stopPropagation();
        closeAllDropdowns();
        this.nextElementSibling.classList.toggle('show');
    });
});
document.addEventListener('click', () => closeAllDropdowns());
function closeAllDropdowns() {
    document.querySelectorAll('.dropdown-menu').forEach(menu => menu.classList.remove('show'));
}

// === FILTERING LOGIC ===
function filterTable() {
    const type = selectedFilters.type;
    const due = selectedFilters.due;
    const status = selectedFilters.status;

    document.querySelectorAll('.inventory-table tbody tr').forEach(row => {
        const matchesType = type === 'All' || row.dataset.type === type;
        const matchesDue = due === 'All' || row.dataset.due === due;
        const matchesStatus = status === 'All' || row.dataset.status === status;

        row.style.display = (matchesType && matchesDue && matchesStatus) ? '' : 'none';
    });
}

const selectedFilters = { type: 'All', due: 'All', status: 'All' };

document.querySelectorAll('.type-filter a').forEach(link => {
    link.addEventListener('click', (e) => {
        e.preventDefault();
        selectedFilters.type = link.dataset.filter;
        filterTable();
    });
});
document.querySelectorAll('.due-filter a').forEach(link => {
    link.addEventListener('click', (e) => {
        e.preventDefault();
        selectedFilters.due = link.dataset.filter;
        filterTable();
    });
});
document.querySelectorAll('.status-filter a').forEach(link => {
    link.addEventListener('click', (e) => {
        e.preventDefault();
        selectedFilters.status = link.dataset.filter;
        filterTable();
    });
});

// === EXPORT LOGIC ===
document.querySelectorAll('.export-toggle + .dropdown-menu a').forEach(link => {
    link.addEventListener('click', function (e) {
        e.preventDefault();
        const action = this.textContent.trim();
        exportToCSV(action);
    });
});

function exportToCSV(type) {
    let rows = document.querySelectorAll('.inventory-table tbody tr');
    let csv = 'Customer ID,Name,Type,Due,Status\n';

    rows.forEach(row => {
        const checkbox = row.querySelector('.checkbox');
        const isVisible = row.style.display !== 'none';
        const isChecked = checkbox?.checked;

        if (
            type === 'Export All Records' ||
            (type === 'Export Filtered Records' && isVisible) ||
            (type === 'Export Selected Records' && isChecked)
        ) {
            const cells = row.querySelectorAll('td');
            csv += [
                cells[1].textContent.trim(),
                cells[3].textContent.trim(),
                cells[4].textContent.trim(),
                cells[5].textContent.trim(),
                cells[6].textContent.trim()
            ].join(',') + '\n';
        }
    });

    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');

    link.setAttribute('href', url);
    link.setAttribute('download', 'customers_export.csv');
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

// === DELETE FUNCTIONALITY ===
const deleteBtn = document.querySelector('.delete-btn');
const deleteModal = document.getElementById('deleteModal');

deleteBtn.addEventListener('click', () => {
    const selectedCheckboxes = document.querySelectorAll('.checkbox:checked');
    if (selectedCheckboxes.length === 0) {
        alert('No customer selected');
        return;
    }
    deleteModal.classList.add('show-modal');
});

function closeDeleteModal() {
    deleteModal.classList.remove('show-modal');
}



function confirmDelete() {
    const selectedCheckboxes = document.querySelectorAll('.checkbox:checked');
    if (selectedCheckboxes.length === 0) {
        alert('No customer selected');
        return;
    }

    const ids = [];
    selectedCheckboxes.forEach(checkbox => {
        const row = checkbox.closest('tr');
        const customerIdCell = row.querySelector('td:nth-child(2)');
        if (customerIdCell) {
            ids.push(customerIdCell.textContent.trim());
        }
    });

    document.getElementById('deleteIds').value = JSON.stringify(ids); // ✅ JSON encode
    document.getElementById('deleteForm').submit();
}

//status toggle

function toggleStatus(button) {
    const row = button.closest('tr');
    const customerId = row.querySelector('td:nth-child(2)').innerText.trim(); // Get customer_id

    fetch("{{ route('customer.toggleStatus') }}", {
        method: "POST",
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': "{{ csrf_token() }}"
        },
        body: JSON.stringify({ id: customerId })
    })
    .then(res => res.json())
    .then(data => {
        // Update UI
        button.textContent = data.status;
        button.classList.remove('active', 'inactive');
        button.classList.add(data.status === 'active' ? 'active' : 'inactive');

        // Also update data-status attribute on row
        row.setAttribute('data-status', data.status);
    })
    .catch(err => {
        alert("Something went wrong while toggling status.");
        console.error(err);
    });
}


</script>
@endpush
