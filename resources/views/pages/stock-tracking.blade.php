@extends('layouts.app')
{{-- ✅ FIX: Pushing the style for the image placeholder directly into this view. --}}
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/stock-management.css') }}">
@endpush

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold">Stock Management</h2>
    </div>

    <!-- Summary Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div>
                        <div class="d-flex justify-content-between align-items-center">
                            <h6 class="text-muted">Total Products</h6>
                            <i class="bi bi-box fs-5 text-primary"></i>
                        </div>
                        <h4 class="fw-bold">{{ $totalProducts }}</h4>
                        <p><span style="color:#03C12C;">+7 </span>from last period</p>
                    </div>  
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div>
                        <div class="d-flex justify-content-between align-items-center">
                            <h6 class="text-muted">In Stock Items</h6>
                            <i class="bi bi-box-seam fs-5 text-success"></i>
                        </div>
                        <h4 class="fw-bold">{{ $inStock }}</h4>
                        <p><span style="color:#03C12C;">+7 </span>from last period</p>
                    </div>  
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div>
                        <div class="d-flex justify-content-between align-items-center">
                            <h6 class="text-muted">Low Stock Items</h6>
                            <i class="bi bi-exclamation-triangle fs-5 text-warning"></i>
                        </div> 
                        <h4 class="fw-bold">{{ $lowStock }}</h4> 
                        <p><span style="color:#03C12C;">+7 </span>from last period</p>
                    </div>      
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div>
                        <div class="d-flex justify-content-between align-items-center">
                            <h6 class="text-muted">Out of Stock Items</h6>
                            <i class="bi bi-x-circle fs-5 text-danger"></i>
                        </div>  
                        <h4 class="fw-bold">{{ $outOfStock }}</h4>
                        <p><span style="color:#03C12C;">+7 </span>from last period</p>
                    </div>      
                </div>
            </div>
        </div>
    </div>

    <!-- filters -->
    <div class=" mb-3 d-flex justify-content-between align-items-center flex-wrap">
        <div class="col-md-3 mb-2">
            <input type="text" id="searchInput" class="form-control" placeholder="Search here...">
        </div>

        <div class="col-md-2 mb-2">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0">
                    <i class="bi bi-funnel text-muted"></i>
                </span>
                <select id="statusFilter" class="form-select border-start-0">
                    <option value="">All</option>
                    <option value="In Stock">In Stock</option>
                    <option value="Low Stock">Low Stock</option>
                    <option value="Out of Stock">Out of Stock</option>
                </select>
            </div>
        </div>

        <div class="col-md-3 mb-2"></div>

        <?php /* <div class="col-md-2 mb-2">
            <a href="{{ route('inventories.create') }}" class="px-5 btn btn-primary text-nowrap w-100 text-center d-flex justify-content-center align-items-center">+ Add Item</a>
        </div> */?>

        <div class="col-md-4 mb-2 d-flex justify-content-end">
            {{-- ✅ ADD: New "Adjust Stock" button next to "Add Item" --}}
            <button type="button" class="btn btn-outline-primary me-2" data-bs-toggle="modal" data-bs-target="#adjustStockModal">
                <i class="bi bi-gear"></i> Adjust Stock
            </button>
            <a href="{{ route('inventories.create') }}" class="btn btn-primary text-nowrap">+ Add Item</a>
        </div>
    </div>


    {{-- Products Table --}}
    <div class="table-responsive rounded shadow-sm" style="min-height: 500px; overflow-y: auto;">
        <table class="table table-striped align-middle mb-0" id="productTable">
            <thead class="text-dark fw-semibold border-bottom" >
                <tr>
                    <th class="py-3">Product Id</th>
                    <th class="py-3">Image</th>
                    <th class="py-3">Product Name</th>
                    <th class="py-3">Supplier</th>
                    <th class="py-3">Available Qty</th>
                    <th class="py-3">Status</th>
                </tr>
            </thead>

            <tbody id="transactionBody">
            @foreach ($products as $product)
            <tr>
                <td class="py-3 text-primary fw-medium">{{ $product->item_code }}</td>
                <td>
                    
                    {{--@if($product->image)
                                <img src="{{ asset('storage/' . $product->image) }}" alt="Product Image" alt="Product" class="rounded-circle" width="40" height="40">
                    @endif--}}
                    {{-- ✅ FIX: Replaced the old image logic with the new @if/@else block. --}}
                        <div class="image-container">
                            @if($product->image)
                                <img src="{{ route('inventories.image', $product->id) }}" alt="{{ $product->name }}">
                            @else
                                <div class="image-placeholder">Image</div>
                            @endif
                        </div>

                </td>
                <td>{{ $product->name }}</td>
                <td>{{ $product->supplier->name ?? 'N/A' }}</td>
                <td>{{ $product->stock_quantity }}</td>
                

                <td>
                    @php
                        $status = 'In Stock';
                        $badgeClass = 'bg-success-subtle text-success';

                        if ($product->stock_quantity < 0) {
                            $status = 'Out of Stock';
                            $badgeClass = 'bg-danger-subtle text-danger';
                        } elseif ($product->stock_quantity <= 20) {
                            $status = 'Low Stock';
                            $badgeClass = 'bg-warning-subtle text-warning';
                        }
                    @endphp
                    <span class="badge {{ $badgeClass }} px-3 py-2 rounded-pill">{{ $status }}</span>
                </td>

            </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <?php /*
    <div class="d-flex justify-content-end mt-4"> 
        <div id="customPagination"></div>
    </div> */?>


    <!-- Stock Movement History -->
    <div class="mt-3 mb-4">
        <div class="text-center mb-3">
            <h4>Recent Stock Movement's</h4>
        </div>

        {{-- Movement Table --}}
        <div class="table-responsive rounded shadow-sm">
            <?php /*<table class="table table-hover align-middle mb-0 text-center" id="transactionTable">
                <thead class="text-dark fw-semibold border-bottom">
                    <tr>
                        <th>Date</th>
                        <th>Product Name</th>
                        <th>Action</th>
                        <th>Quantity</th>
                        <th>Source</th>
                    </tr>
                </thead>
                <tbody id="transactionBody">
                    @foreach($recentMovements as $recentMovement)
                        <tr>
                            {{--<td>{{ \Carbon\Carbon::parse($recentMovement['date'])->format('d-m-Y') }}</td>--}}
                            <td>
                                {{ $recentMovement['date'] ? \Carbon\Carbon::parse($recentMovement['date'])->format('d-m-Y') : 'N/A' }}
                            </td>

                            <td>{{ $recentMovement['product_name'] }}</td>
                            <td>{{ $recentMovement['action'] }}</td>
                            <td>{{ $recentMovement['quantity'] }}</td>
                            <td class="py-3 text-primary fw-medium">{{ $recentMovement['source'] }}</td>

                        </tr>
                    @endforeach
                    
                </tbody>
            </table> */?>
            {{-- ✅ FIX: Added a unique ID to the table so our CSS can target it specifically. --}}
            <table class="table table-hover align-middle mb-0 text-center" id="stockMovementTable">
                <thead class="text-dark fw-semibold border-bottom" style="text-align:center;">
                    <tr>
                        <th style="text-align:center;">Date</th>
                        <th style="text-align:center;">Product Name</th>
                        <th style="text-align:center;">Action</th>
                        <th style="text-align:center;">Quantity</th>
                        <th style="text-align:center;">Source</th>
                    </tr>
                </thead>
                <tbody>
                    {{--@foreach($recentMovements as $recentMovement)--}}
                     @forelse($recentMovements as $recentMovement)
                        <tr>
                            <td>
                                {{ $recentMovement['date'] ? \Carbon\Carbon::parse($recentMovement['date'])->format('d-m-Y') : 'N/A' }}
                            </td>
                            <td>{{ $recentMovement['product_name'] }}</td>
                            <td>{{ $recentMovement['action'] }}</td>
                            <td>{{ $recentMovement['quantity'] }}</td>
                            <td class="py-3 text-primary fw-medium">{{ $recentMovement['source'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4">No recent stock movements found.</td>
                        </tr>
                    @endforelse
                    {{--@endforeach--}}
                </tbody>
            </table>
        </div>

        {{-- This will render the styled pagination links --}}
        <div class="d-flex justify-content-end mt-4">
            {{ $recentMovements->links('pagination::default') }}
        </div>

        
    
    </div>


    {{-- ✅ ADD: The new modal for stock adjustment --}}
    <div class="modal fade adjust-stock-modal" id="adjustStockModal" tabindex="-1" aria-labelledby="adjustStockModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="adjustStockModalLabel">Adjust Item Stock</h5>
                    <button type="button" class="btn-close btn-close-black" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('stock.adjust') }}" method="POST">
                    @csrf
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label for="inventory_id" class="form-label">Select Item</label>
                            <select class="form-select" id="inventory_id" name="inventory_id" required>
                                <option value="" selected disabled>-- Select an item --</option>
                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}">{{ $product->name }} ({{ $product->item_code }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="quantity" class="form-label">Quantity</label>
                            <input type="number" class="form-control" id="quantity" name="quantity" min="1" placeholder="e.g., 10" required>
                        </div>

                        <div class="mb-3">
                            <label for="type" class="form-label">Adjustment Action</label>
                            <select class="form-select" id="type" name="type" required>
                                <option value="" selected disabled>-- Select an action --</option>
                                <option value="increment">Increment (Add to Stock)</option>
                                <option value="decrement">Decrement (Remove from Stock)</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="reason" class="form-label">Reason for Adjustment</label>
                            <textarea class="form-control" id="reason" name="reason" rows="3" placeholder="e.g., Found during stock take, Damaged goods, etc." required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Adjustment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
 
</div>


<!-- DataTables Scripts -->
@push('scripts')
{{-- ✅ FIX: Pushing a new style block specifically for the movement table layout. --}}
    <style>
        #stockMovementTable {
            /* This forces the table to respect the column widths we define below */
            table-layout: fixed;
            width: 100%;
        }

        /* Define the width for each column */
        #stockMovementTable th:nth-child(1) { width: 15%; } /* Date */
        #stockMovementTable th:nth-child(2) { width: 35%; } /* Product Name */
        #stockMovementTable th:nth-child(3) { width: 15%; } /* Action */
        #stockMovementTable th:nth-child(4) { width: 10%; } /* Quantity */
        #stockMovementTable th:nth-child(5) { width: 25%; } /* Source */

        #stockMovementTable td {
            /* This allows long text in any cell to wrap instead of shrinking other columns */
            word-wrap: break-word;
            white-space: normal;
        }
    </style>

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

<!-- Product & Order JSON Data -->
<script id="products-data" type="application/json">
    {!! $products->toJson(JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
</script>

<?php /*
<script id="orders-data" type="application/json">
    {!! $orders->toJson(JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
</script>
*/?>
<script id="orders-data" type="application/json">
    []
</script>


<script>
    document.addEventListener('DOMContentLoaded', function () {
        const productsScript = document.getElementById('products-data');
        const ordersScript = document.getElementById('orders-data');

        let products = [];
        let orders = [];

        try {
            products = JSON.parse(productsScript.textContent.trim());
            orders = JSON.parse(ordersScript.textContent.trim());
        } catch (e) {
            console.error("Error parsing JSON", e);
        }

        console.log("All products:", products);
        console.log("All orders:", orders);

        const productSelect = document.getElementById('productName');
        const supplierInput = document.getElementById('supplierName');
        const orderSelect = document.getElementById('orderInvoice');
        const quantityInput = document.getElementById('quantity');

        let selectedProductId = null;

        productSelect.addEventListener('change', function () {
            selectedProductId = parseInt(this.value);
            const selectedProduct = products.find(p => p.id === selectedProductId);
            console.log("Selected product:", selectedProduct);

            if (selectedProduct && selectedProduct.supplier) {
                supplierInput.value = selectedProduct.supplier.name;
            } else {
                supplierInput.value = 'N/A';
            }

            quantityInput.value = '';
            orderSelect.selectedIndex = 0;
        });

        orderSelect.addEventListener('change', function () {
            const selectedOrderId = parseInt(this.value);
            const order = orders.find(o => o.id === selectedOrderId);
            console.log("Selected product:", selectedProduct);
            if (order && order.order_items) {
                const matchingItem = order.order_items.find(item => item.product_id === selectedProductId);
                if (matchingItem) {
                    quantityInput.value = matchingItem.quantity;
                } else {
                    quantityInput.value = '0';
                }
            }
        });
    });
</script>


<script>
    $(document).ready(function () {
        // const table = $('#productTable').DataTable({
        //     pageLength: 8,
        //     lengthChange: false,
        //     ordering: true,
        //     dom: 'rtp',
        //     language: {
        //         search: "",
        //         searchPlaceholder: "Search...",
        //         paginate: {
        //             previous: "Prev",
        //             next: "Next"
        //         }
        //     }
        // });
        const table = $('#productTable').DataTable({
            pageLength: 8,
            lengthChange: false,
            ordering: true,
            // ✅ FIX: Use the 'dom' option to correctly position the pagination.
            dom: "t" + "<'row'<'col-sm-12 d-flex justify-content-end mt-4'p>>",
            language: {
                search: "",
                searchPlaceholder: "Search...",
                paginate: {
                    previous: "Prev",
                    next: "Next"
                }
            }
        });

        // Function to move pagination into your custom container
        // function movePagination() {
        //     const paginate = $('#productTable_paginate');
        //     $('#customPagination').empty().append(paginate);
        // }

        // // Move it after first render
        // movePagination();

        // Also move it after every redraw
        // table.on('draw', function () {
        //     movePagination();
        // });

        $('#searchInput').on('keyup', function () {
            table.search(this.value).draw();
        });

        // $('#statusFilter').on('change', function () {
        //     const selectedStatus = $(this).val();
        //     table.rows().every(function () {
        //         const row = this.node();
        //         const status = $(row).find('td:last span').text().trim(); // last td contains status
        //         if (!selectedStatus || status === selectedStatus) {
        //             $(row).show();
        //         } else {
        //             $(row).hide();
        //         }
        //     });
        // });
        // This filter logic is also correct and remains.
        $('#statusFilter').on('change', function () {
            const selectedStatus = $(this).val();
            // Using DataTables' own search API for the column is slightly more efficient
            table.column(5).search(selectedStatus).draw();
        });
    });


    
</script>
@endpush


@endsection
