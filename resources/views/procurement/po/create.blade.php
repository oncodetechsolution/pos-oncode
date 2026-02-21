@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/billing.css') }}">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
{{-- ✅ ADDED: Styles for the edit button --}}
<link rel="stylesheet" href="{{ asset('css/billing_enhancement.css') }}">
@endpush

@section('content')
@include('partials._alerts')

<div class="billing-container">
    {{-- ✅ START: DYNAMIC HEADER --}}
    @php
        $isEdit = isset($purchaseOrder);
    @endphp
    <div class="billing-header">
        {{--<h2>New Purchase Order (PO)</h2>--}}
        <h2>{{ $isEdit ? 'Edit Purchase Order' : 'New Purchase Order (PO)' }}</h2>

        <a href="{{ route('procurement.history') }}" class="btn dark">PO History</a>
    </div>

   <?php /* <form action="{{ route('purchase-orders.store') }}" method="POST" id="purchaseOrderForm">
        @csrf */ ?>
    {{-- ✅ START: DYNAMIC FORM ACTION & METHOD --}}
    <form action="{{ $isEdit ? route('purchase-orders.update', $purchaseOrder->id) : route('purchase-orders.store') }}" method="POST" id="purchaseOrderForm">
        @csrf
        @if($isEdit)
            @method('PUT')
        @endif
    {{-- ✅ END: DYNAMIC FORM ACTION & METHOD --}}
        <div class="form-card">
            <div class="invoice-section">
                <div class="left-container">
                    <div class="row">
                        <div class="col">
                            <label>PO Number</label>
                            {{--<input type="text" name="po_number" placeholder="Enter a unique PO Number" value="{{ old('po_number', $purchaseOrder->po_number ?? '') }}" required>--}}
                            {{-- ✅ FIX: Use optional() helper or null coalescing operator --}}
                            <input type="text" name="po_number" placeholder="Enter a unique PO Number" value="{{ old('po_number', $purchaseOrder->po_number ?? '') }}" required>
                            @error('po_number') <div class="text-danger">{{ $message }}</div> @enderror
                        </div>
                        <div class="col">
                            <label>Order Date</label>
                            {{--<input type="date" name="order_date" value="{{ old('order_date',$purchaseOrder->order_date ?? now()->toDateString()) }}">--}}
                            <input type="date" name="order_date" value="{{ old('order_date', $purchaseOrder->order_date ?? now()->toDateString()) }}">
                            @error('order_date') <div class="text-danger">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="row">
                        <div class="col">
                            <label>Supplier Name</label>
                            <div class="input-group customer-name-wrapper">
                                <?php /* {{--<input type="hidden" name="supplier_id" id="supplier_id" value="{{ old('supplier_id',  $purchaseOrder->supplier_id ?? '') }}">
                                <input type="text" name="supplier_name" placeholder="Search..." autocomplete="off" class="cust-item-search" value="{{ old('supplier_name', optional($purchaseOrder->supplier)->name ?? '') }}">
                                <div class="search-results" id="supplier-results"></div>--}}
                                <input type="hidden" name="supplier_id" id="supplier_id" value="{{ old('supplier_id', $purchaseOrder->supplier_id ?? '') }}">
                                <input type="text" name="supplier_name" placeholder="Search..." autocomplete="off" class="cust-item-search" value="{{ old('supplier_name', optional($purchaseOrder->supplier)->name ?? '') }}">*/ ?>
                                {{-- ✅ START: THE DEFINITIVE FIX --}}
                                @if($isEdit)
                                    <input type="hidden" name="supplier_id" id="supplier_id" value="{{ old('supplier_id', $purchaseOrder->supplier_id) }}">
                                    <input type="text" name="supplier_name" placeholder="Search..." autocomplete="off" class="cust-item-search" value="{{ old('supplier_name', $purchaseOrder->supplier->name) }}">
                                @else
                                    <input type="hidden" name="supplier_id" id="supplier_id" value="{{ old('supplier_id', $defaultSupplier->id ?? '') }}">
                                    <input type="text" name="supplier_name" placeholder="Search..." autocomplete="off" class="cust-item-search" value="{{ old('supplier_name', $defaultSupplier->name ?? '') }}">
                                @endif
                                {{-- ✅ END: THE DEFINITIVE FIX --}}
                                <div class="search-results" id="supplier-results"></div>
                                <a href="{{ route('supplier.index')}}" class="add-icon" title="Add New Supplier">
                                    <i class="bi bi-plus-circle-fill"></i>
                                </a>
                                @error('supplier_id') <div class="text-danger">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="col">
                            <label>Expected Delivery Date</label>
                            {{--<input type="date" name="expected_date" value="{{ old('expected_date', $purchaseOrder->expected_date ?? now()->addDays(7)->toDateString()) }}">--}}
                            <input type="date" name="expected_date" value="{{ old('expected_date', $purchaseOrder->expected_date ?? now()->addDays(7)->toDateString()) }}">
                            @error('expected_date') <div class="text-danger">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>

                <div class="right-container">
                    <div class="total-box">
                        <label>Total Order Amount</label>
                        <div class="total-amount" id="live-total">0.00 {{ $currencySymbol }}</div>
                    </div>
                </div>
            </div>

            <div class="row-old row-header">
                <div>Item</div><div>Quantity</div><div>Unit Price</div><div>Exp. Tax (%)</div><div>Agreed Discount</div><div>Total</div><div></div>
            </div>
            
            @error('items') <div class="text-danger" style="margin-bottom: 10px;">{{ $message }}</div> @enderror

            {{-- ✅ MODIFICATION: These containers now work together for the edit-in-place feature --}}
            

            {{-- ✅ START: STRUCTURAL CORRECTION --}}
            
            {{-- 1. The active row for editing/adding always stays on top. --}}
            <div id="item-container"></div>

            {{-- 2. The action buttons are now in the middle. --}}
            <div class="form-actions-bar">
                <button type="button" id="add-item" class="btn success add-btn">
                    <i class="bi bi-plus-circle"></i> Add Item
                </button>
                <a href="{{ route('inventories.create') }}" class="btn btn-primary add-btn" target="_blank">
                    <i class="bi bi-box-seam"></i> Add New Product
                </a>
            </div>

            {{-- 3. The container for completed items is now below the button bar. --}}
            <div id="added-items-container">
                {{-- ✅ Loop through existing items if in edit mode --}}
                @if($isEdit)
                    @foreach($purchaseOrder->items as $item)
                        <div class="row-old item-row">
                            <input type="hidden" name="items[{{ $loop->index }}][item_code]" class="item-id" value="{{ $item->inventory_id }}">
                            <div class="input-group">
                                <input type="text" name="items[{{ $loop->index }}][name]" class="item-search" value="{{ optional($item->inventory)->item_code }} - {{ optional($item->inventory)->name }}" readonly style="border: none;">
                            </div>
                            <input type="number" name="items[{{ $loop->index }}][quantity]" class="qty" value="{{ $item->quantity }}" readonly>
                            <input type="text" name="items[{{ $loop->index }}][unit_price]" value="{{ number_format($item->unit_price, 2, '.', '') }}" readonly>
                            <input type="text" name="items[{{ $loop->index }}][tax]" value="{{ $item->tax_percentage }}" readonly>
                            <div class="discount-wrapper">
                                <input type="text" value="{{ number_format($item->discount_amount, 2, '.', '') }}" readonly>
                                <input type="hidden" name="items[{{ $loop->index }}][discount]" class="final-discount-value" value="{{ $item->discount_amount }}">
                                <i class="bi bi-percent discount-mode-toggle" title="Switch to Percentage Discount" style="display: none;"></i>
                            </div>
                            <div class="total-with-remove">
                                <input type="text" name="items[{{ $loop->index }}][total]" value="{{ number_format($item->total, 2, '.', '') }}" readonly>
                                <button type="button" class="btn info edit-row" title="Edit Item" style="display: inline-block;"><i class="bi bi-pencil-fill"></i></button>
                                <button type="button" class="btn danger remove-row"><i class="bi bi-x-lg"></i></button>
                            </div>
                        </div>
                    @endforeach
                @endif

            </div>
            
            {{-- ✅ END: STRUCTURAL CORRECTION --}}


            <div class="modal-actions" style="margin-top: 30px; border-top: 1px solid #EDEFF2; padding-top: 20px;">
                <?php /* <button type="submit" class="btn primary">Save Purchase Order</button> */ ?>
                {{-- ✅ DYNAMIC BUTTON TEXT --}}
                <button type="submit" class="btn primary">{{ $isEdit ? 'Update Purchase Order' : 'Save Purchase Order' }}</button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
{{-- ✅ MODIFICATION: The entire script block is replaced with the advanced version --}}
<script>
document.addEventListener('DOMContentLoaded', function() {
    // let itemIndex = 1;
     // ✅ DYNAMICALLY INITIALIZE ITEM INDEX
     const isEditMode = {{ $isEdit ? 'true' : 'false' }};
    let itemIndex = {{ $isEdit ? $purchaseOrder->items->count() : 1 }};
    const currencySymbol = @json($currencySymbol);

    // --- Core Row Management ---
    // ✅ Only add an initial row if we are in CREATE mode
    // if (!isEditMode) {
    //     addNewRow();
    // } else {
    //     // If editing, make sure the total is calculated on page load
    //     updateLiveTotal();
    // }

    function addNewRow() {
        const activeContainer = document.getElementById('item-container');
        const newRow = document.createElement('div');
        newRow.className = 'row-old item-row';
        newRow.innerHTML = `
            <input type="hidden" name="items[${itemIndex}][item_code]" class="item-id">
            <div class="input-group">
                <input type="text" name="items[${itemIndex}][name]" class="item-search" placeholder="Search product..." autocomplete="off">
                <div class="search-results item-results"></div>
            </div>
            <input type="number" name="items[${itemIndex}][quantity]" class="qty" value="1" min="1">
            <input type="text" name="items[${itemIndex}][unit_price]" placeholder="Unit Price (${currencySymbol})">
            <input type="text" name="items[${itemIndex}][tax]" placeholder="Exp. Tax %">
            <div class="discount-wrapper">
                <input type="text" placeholder="Discount (${currencySymbol})" class="discount" value="0" data-discount-mode="price">
                <input type="hidden" name="items[${itemIndex}][discount]" class="final-discount-value" value="0">
                <i class="bi bi-percent discount-mode-toggle" title="Switch to Percentage Discount"></i>
            </div>
            <div class="total-with-remove">
                <input type="text" name="items[${itemIndex}][total]" placeholder="Total (${currencySymbol})" readonly>
                <button type="button" class="btn info edit-row" title="Edit Item"><i class="bi bi-pencil-fill"></i></button>
                <button type="button" class="btn danger remove-row"><i class="bi bi-x-lg"></i></button>
            </div>`;
        activeContainer.appendChild(newRow);
        newRow.querySelector('.item-search').focus();
        itemIndex++;
    }

    document.getElementById('add-item').addEventListener('click', () => {
        const activeContainer = document.getElementById('item-container');
        const addedContainer = document.getElementById('added-items-container');
        const currentRow = activeContainer.querySelector('.item-row');

        if (currentRow) {
            const itemIdInput = currentRow.querySelector('.item-id');
            if (!itemIdInput || !itemIdInput.value) {
                alert('Please select an item before adding a new one.');
                currentRow.querySelector('.item-search').focus();
                return;
            }
            // Lock the row and move it
            currentRow.querySelectorAll('input:not([type=hidden])').forEach(input => input.readOnly = true);
            currentRow.querySelector('.item-search').style.border = 'none';
            currentRow.querySelector('.discount-mode-toggle').style.display = 'none';
            currentRow.querySelector('.edit-row').style.display = 'inline-block';
            addedContainer.prepend(currentRow);
        }
        addNewRow();
    });

    // --- Edit-In-Place Logic ---

    document.getElementById('added-items-container').addEventListener('click', function(e) {
        const editBtn = e.target.closest('.edit-row');
        if (!editBtn) return;

        const rowToEdit = editBtn.closest('.item-row');
        const activeContainer = document.getElementById('item-container');
        const currentActiveRow = activeContainer.querySelector('.item-row');

        if (currentActiveRow) currentActiveRow.remove();

        // Unlock the row for editing
        rowToEdit.querySelectorAll('input:not([type=hidden])').forEach(input => input.readOnly = false);
        rowToEdit.querySelector('.item-search').style.border = '';
        rowToEdit.querySelector('.discount-mode-toggle').style.display = 'inline-block';
        editBtn.style.display = 'none';
        
        activeContainer.appendChild(rowToEdit);
        rowToEdit.querySelector('.item-search').focus();
        updateLiveTotal();
    });

    // --- Calculation and Search Logic ---

    function calculateRowTotal(row) {
        const qty = parseFloat(row.querySelector('.qty').value) || 0;
        const price = parseFloat(row.querySelector('[name$="[unit_price]"]').value) || 0;
        const taxPct = parseFloat(row.querySelector('[name$="[tax]"]').value) || 0;
        const discountValue = parseFloat(row.querySelector('.discount').value) || 0;
        const discountMode = row.querySelector('.discount').dataset.discountMode || 'price';
        const finalDiscountInput = row.querySelector('.final-discount-value');

        const itemSubtotal = qty * price;
        let totalDiscountAmount = 0;

        if (discountMode === 'price') {
            totalDiscountAmount = discountValue; // Discount is per-item, not multiplied by qty on PO
        } else { // percentage
            totalDiscountAmount = itemSubtotal * (discountValue / 100);
        }
        
        if(finalDiscountInput) finalDiscountInput.value = totalDiscountAmount.toFixed(2);

        const taxAmount = itemSubtotal * (taxPct / 100);
        const finalTotal = (itemSubtotal + taxAmount) - totalDiscountAmount;

        row.querySelector('[name$="[total]"]').value = finalTotal.toFixed(2);
        updateLiveTotal();
    }

    function updateLiveTotal() {
        let total = 0;
        document.querySelectorAll('#item-container .item-row, #added-items-container .item-row').forEach(row => {
            const totalInput = row.querySelector('[name$="[total]"]');
            if (totalInput && totalInput.value) {
                total += parseFloat(totalInput.value);
            }
        });
        document.getElementById('live-total').innerText = total.toFixed(2) + ' ' + currencySymbol;
    }

    // Event delegation for all row inputs
    document.addEventListener('input', e => {
        const row = e.target.closest('.item-row');
        if (row && (e.target.matches('.qty, [name$="[unit_price]"], [name$="[tax]"], .discount'))) {
            calculateRowTotal(row);
        }
    });
    
    // Event delegation for discount toggle
    document.addEventListener('click', e => {
        if (e.target.classList.contains('discount-mode-toggle')) {
            toggleDiscountMode(e.target);
        }
        if (e.target.closest('.remove-row')) {
            e.target.closest('.item-row').remove();
            updateLiveTotal();
        }
    });

    function toggleDiscountMode(icon) {
        const wrapper = icon.closest('.discount-wrapper');
        const input = wrapper.querySelector('.discount');
        if (input.dataset.discountMode === 'price') {
            input.dataset.discountMode = 'percentage';
            input.placeholder = 'Discount (%)';
            icon.classList.replace('bi-percent', 'bi-cash-coin');
            icon.title = 'Switch to Price Discount';
        } else {
            input.dataset.discountMode = 'price';
            input.placeholder = `Discount (${currencySymbol})`;
            icon.classList.replace('bi-cash-coin', 'bi-percent');
            icon.title = 'Switch to Percentage Discount';
        }
        calculateRowTotal(wrapper.closest('.item-row'));
    }
    
    // Supplier Live Search
    document.querySelector('.cust-item-search').addEventListener('input', function () {
        const q = this.value.trim();
        const results = document.getElementById('supplier-results');
        if (q.length < 2) return results.innerHTML = '';
        fetch(`/search/suppliers?search=${encodeURIComponent(q)}`)
            .then(res => res.json())
            .then(arr => {
                results.innerHTML = '';
                arr.forEach(s => {
                    const d = document.createElement('div');
                    d.className = 'result-item';
                    d.innerText = s.name;
                    d.dataset.id = s.id;
                    d.addEventListener('click', () => {
                        this.value = s.name;
                        document.getElementById('supplier_id').value = s.id;
                        results.innerHTML = '';
                    });
                    results.appendChild(d);
                });
            });
    });

    // Item Live Search with Stock Count
    document.addEventListener('input', e => {
        if (!e.target.classList.contains('item-search')) return;
        const q = e.target.value.trim();
        const box = e.target.closest('.input-group').querySelector('.item-results');
        if (q.length < 2) return box.innerHTML = '';

        fetch(`/search/items?q=${encodeURIComponent(q)}&context=purchase`)
            .then(res => res.json())
            .then(arr => {
                box.innerHTML = '';
                arr.forEach(item => {
                    const d = document.createElement('div');
                    d.className = 'result-item';
                    let stockClass = item.stock_quantity > 20 ? 'text-success' : (item.stock_quantity > 0 ? 'text-warning' : 'text-danger');
                    d.innerHTML = `
                        <div class="item-info"><strong>${item.item_code}</strong> - ${item.name}</div>
                        <div class="item-stock ${stockClass}">Stock: ${item.stock_quantity}</div>
                    `;
                    d.addEventListener('click', () => {
                        const row = e.target.closest('.item-row');
                        row.querySelector('.item-id').value = item.id;
                        e.target.value = `${item.item_code} - ${item.name}`;
                        row.querySelector('[name$="[unit_price]"]').value = item.unit_price;
                        row.querySelector('[name$="[tax]"]').value = item.tax;
                        calculateRowTotal(row);
                        box.innerHTML = '';
                    });
                    box.appendChild(d);
                });
            });
    });

    // Initial setup
    // addNewRow();
    // --- Initial Page Setup (THE FIX) ---
    if (isEditMode) {
        // If we are editing, just calculate the total of the pre-rendered items.
        updateLiveTotal();
    } else {
        // If we are creating, add exactly one blank row to start.
        addNewRow();
    }
});
</script>
@endpush