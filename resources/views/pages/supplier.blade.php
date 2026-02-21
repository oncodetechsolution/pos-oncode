@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/supplier.css') }}">
@endpush

@section('content')
    
 @php
    $totalSuppliers = $totalSuppliers ?? 0;
    $activeSuppliers = $activeSuppliers ?? 0;
    $totalOrders = $totalOrders ?? 0;
@endphp
    
 <!-- Supplier Content -->
            <div class="supplier-content">
                
                <div class="title-header">
                    <h1 class="title">Supplier Management</h1>
                    <form action="{{ route('settlements.suppliers.show') }}" method="GET">
                        <button type="submit" class="settlement-btn">Settlements</button>
                    </form>
                </div>


                <!-- Stats Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-value primary"><?php echo $totalSuppliers; ?></div>
                        <div class="stat-label">Total Suppliers</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value success"><?php echo $activeSuppliers; ?></div>
                        <div class="stat-label">Active Suppliers</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value info"><?php echo $totalOrders; ?></div>
                        <div class="stat-label">Total Orders</div>
                    </div>
                </div>

                <!-- Action Bar -->
                <div class="action-bar">
                    <div class="search-supplier">
                        <span class="search-supplier-icon">🔍</span>
                        <input type="text" placeholder="Search Supplier">
                    </div>
                    <div class="action-buttons">
                       
                        <button class="btn btn-primary" onclick="openAddModal()">
                            <span>+</span> Add Supplier
                        </button>
                    </div>
                </div>

                <!-- Supplier Table -->
                <div class="supplier-table">
                    <div class="supplier-table-header">
                        <div class="checkbox-container">
                            <div class="custom-checkbox"></div>
                        </div>
                        <div>Supplier</div>
                        <div>Contact</div>
                        <div>Category</div>
                        <div>Orders</div>
                        <div>Status</div>
                        <div>Action</div>
                    </div>
                   <div class="supplier-table-body" id="supplierTableBody">
                        @foreach($suppliers as $supplier)
                            <div class="supplier-row" data-id="{{ $supplier->id }}">
                                <div class="checkbox-container">
                                    <div class="custom-checkbox"></div>
                                </div>
                                <div class="supplier-name">{{ $supplier->name }}</div>
                                <div class="supplier-contact">{{ $supplier->contact_number }}</div>
                                <div class="supplier-products">{{ $supplier->category }}</div>
                                <div class="supplier-rating">
                                    {{--<div class="rating-value">{{ $supplier->rating }}</div>--}}
                                    <div class="rating-value">{{ $supplier->total_orders }}</div>
                                    
                                </div>
                                <div class="supplier-status">
                                    <span class="status-badge status-{{ $supplier->status }}">
                                        {{ ucfirst($supplier->status) }}
                                    </span>
                                </div>
                                <div class="supplier-actions">
                                    <a href="{{ route('suppliers.view', $supplier->id) }}" class="action-btn" title="View History" style="text-decoration:none;"><i class="fas fa-eye"></i></a>
                                    {{--<button type="button" 
                                            class="btn btn-success btn-sm" 
                                            onclick="window.location.href='{{ route('suppliers.view', $supplier->id) }}'" 
                                            title="View History">
                                        <i class="fas fa-eye"></i>
                                    </button>--}}
                                    <button class="action-btn" onclick="openEditModal({{ json_encode($supplier) }})"><i class="fas fa-pen-to-square"></i></button>
                                    <button class="action-btn btn-danger" onclick="deleteSupplier({{ $supplier->id }})"><i class="fas fa-trash"></i></button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="pagination-container" style="margin-top: 20px; display: flex; justify-content: flex-end;">
                    {{ $suppliers->links('pagination::default') }}
                </div>


            </div>
        </main>
    </div>

    <!-- Add/Edit Supplier Modal -->
    <div class="modal-overlay" id="supplierModal">
        <div class="modal">
            <div class="modal-header">
                <h2 class="modal-title" id="modalTitle">Add New Supplier</h2>
            </div>
            <form id="supplierForm">
                <input type="hidden" id="supplierId" name="id">
                
                <div class="form-group">
                    <label class="form-label" for="supplierName">Supplier Name :</label>
                    <input type="text" class="form-input" id="supplierName" name="name" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="supplierEmail">Email :</label>
                    <input type="email" class="form-input" id="supplierEmail" name="email" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="supplierPhone">Phone :</label>
                    <input type="tel" class="form-input" id="supplierPhone" name="phone" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="supplierAddress">Address :</label>
                    <textarea class="form-textarea" id="supplierAddress" name="address" ></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label" for="supplierStatus">Status :</label>
                    <select class="form-select" id="supplierStatus" name="status" >
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="supplierCategory">Category :</label>
                    <input type="text" class="form-input" id="supplierCategory" name="category" >
                </div>
              
                
                <div class="modal-actions">
                    <button type="button" class="btn-cancel" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn-submit" id="submitBtn">Add Supplier</button>
                </div>
            </form>
        </div>
    </div>

    
   <script>
    // Modal functionality
    function openAddModal() {
        document.getElementById('modalTitle').textContent = 'Add New Supplier';
        document.getElementById('submitBtn').textContent = 'Add Supplier';
        document.getElementById('supplierForm').reset();
        document.getElementById('supplierId').value = '';
        document.getElementById('supplierModal').classList.add('active');
    }

   function openEditModal(supplier) {
    document.getElementById('modalTitle').textContent = 'Edit Supplier';
    document.getElementById('submitBtn').textContent = 'Update Supplier';
    
    // Populate form with supplier data
    document.getElementById('supplierId').value = supplier.id;
    document.getElementById('supplierName').value = supplier.name;
    document.getElementById('supplierEmail').value = supplier.email;
    document.getElementById('supplierPhone').value = supplier.contact_number;
    document.getElementById('supplierAddress').value = supplier.address;
    document.getElementById('supplierStatus').value = supplier.status;
    document.getElementById('supplierCategory').value = supplier.category;
    // document.getElementById('supplierRating').value = supplier.rating;
    // document.getElementById('supplierOrders').value = supplier.total_orders;
    
    document.getElementById('supplierModal').classList.add('active');
}

    function closeModal() {
        document.getElementById('supplierModal').classList.remove('active');
    }

    // Form submission
    document.getElementById('supplierForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const supplierId = formData.get('id');
        const url = supplierId ? `/suppliers/${supplierId}` : '/suppliers';
        const method = supplierId ? 'PUT' : 'POST';
        
        fetch(url, {
            method: method,
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(Object.fromEntries(formData))
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                closeModal();
                window.location.reload();
            } else {
                alert('Error: ' + JSON.stringify(data.errors));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred');
        });
    });



    function deleteSupplier(id) {
        if (confirm('Are you sure you want to delete this supplier?')) {
            fetch(`/suppliers/${id}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    window.location.reload();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while deleting the supplier');
            });
        }
    }

    // Search functionality
    document.querySelector('.search-supplier input').addEventListener('input', function(e) {
        const searchTerm = e.target.value;
        
        if (searchTerm.length > 2 || searchTerm.length === 0) {
            fetch('/suppliers/search', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ search: searchTerm })
            })
            .then(response => response.json())
            .then(data => {
                const tableBody = document.getElementById('supplierTableBody');
                tableBody.innerHTML = '';
                
                data.forEach(supplier => {
                    tableBody.innerHTML += `
                        <div class="supplier-row" data-id="${supplier.id}">
                            <div class="checkbox-container">
                                <div class="custom-checkbox"></div>
                            </div>
                            <div class="supplier-name">${supplier.name}</div>
                            <div class="supplier-contact">${supplier.contact_number}</div>
                            <div class="supplier-products">${supplier.category}</div>
                            <div class="supplier-rating">
                                <div class="rating-value">${supplier.rating}</div>
                                <div class="rating-count">${supplier.total_orders} orders</div>
                            </div>
                            <div class="supplier-status">
                                <span class="status-badge status-${supplier.status}">
                                    ${supplier.status.charAt(0).toUpperCase() + supplier.status.slice(1)}
                                </span>
                            </div>
                            <div class="supplier-actions">
                                <button class="action-btn" onclick="openEditModal(${JSON.stringify(supplier)})">✏️</button>
                                <button class="action-btn" onclick="deleteSupplier(${supplier.id})">🗑️</button>
                            </div>
                        </div>
                    `;
                });
            });
        }
    });

    // Other existing JavaScript functionality
    document.addEventListener('DOMContentLoaded', function() {
        // Checkbox functionality
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('custom-checkbox')) {
                e.target.style.backgroundColor = e.target.style.backgroundColor ? '' : '#3a2f6b';
                e.target.style.borderColor = e.target.style.backgroundColor ? '#3a2f6b' : '#ddd';
            }
        });

        // Search input focus effects
        const searchInput = document.querySelector('.search-input');
        if (searchInput) {
            searchInput.addEventListener('focus', function() {
                this.style.backgroundColor = 'rgba(255,255,255,0.3)';
            });
            searchInput.addEventListener('blur', function() {
                this.style.backgroundColor = 'rgba(255,255,255,0.2)';
            });
        }
    });



    ///order management
    // Open Order Modal
function openOrderModal() {
    document.getElementById('orderModalTitle').textContent = 'Place New Order';
    document.getElementById('orderForm').reset();
    document.getElementById('orderId').value = '';
    document.getElementById('orderModal').classList.add('active');
}

function editOrder(orderId) {
    // Fetch order via AJAX
    fetch(`/orders/${orderId}`)
        .then(res => res.json())
        .then(order => {
            document.getElementById('orderModalTitle').textContent = 'Edit Order';
            document.getElementById('orderId').value = order.id;
            document.getElementById('orderSupplier').value = order.supplier_id;
            document.getElementById('orderAmount').value = order.total_amount;
            document.getElementById('orderStatus').value = order.status;
            document.getElementById('orderModal').classList.add('active');
        });
}

function closeOrderModal() {
    document.getElementById('orderModal').classList.remove('active');
}

// Submit Order Form
document.getElementById('orderForm').addEventListener('submit', function (e) {
    e.preventDefault();

    const formData = new FormData(this);
    const id = formData.get('order_id');
    const url = id ? `/orders/${id}` : '/orders';
    const method = id ? 'PUT' : 'POST';

    fetch(url, {
        method: method,
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json',
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(Object.fromEntries(formData)),
    })
        .then(res => res.json())
        .then(data => {
            alert(data.message || 'Order saved!');
            closeOrderModal();
            window.location.reload();
        });
});

function cancelOrder(id) {
    if (confirm("Cancel this order?")) {
        fetch(`/orders/${id}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json',
            },
        })
        .then(res => res.json())
        .then(data => {
            alert(data.message || 'Order cancelled');
            window.location.reload();
        });
    }
}

</script>

@endsection
