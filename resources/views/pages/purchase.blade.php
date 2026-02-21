@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/billing.css') }}">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
<style>
    #invoice-summary-modal .modal-actions button:focus {
        outline: 2px solid #007bff;
        background-color: #e0f0ff;
        color:#007bff;
    }
</style>

@endpush

@section('content')
@include('partials._alerts')

<div class="billing-container">
    <div class="billing-header">
       
        {{--✅: Dynamically change title for create vs. edit --}}
        <?php /* <h2>{{ isset($draft) ? 'Edit Purchase Order' : 'New Purchase Order' }}</h2> */ ?>
        <h2>
            @if(isset($draft) && $draft instanceof \App\Models\Order)
                Edit Purchase Invoice
            @elseif(isset($draft))
                Edit Draft Invoice
            @else
                New Purchase Invoice
            @endif
        </h2>
        <button class="btn dark" id="purchase-history">History</button>
    </div>


    

    {{-- ✅ START: DYNAMIC FORM ACTION & METHOD --}}
    @php
        $formAction = route('purchase.store'); // Default for new
        if (isset($draft)) {
            if ($draft instanceof \App\Models\Order) {
                $formAction = route('purchase.updateFinal', $draft->id);
            } elseif ($draft instanceof \App\Models\DraftOrder) {
                $formAction = route('purchase.update', $draft->id);
            }
        }
    @endphp
    
    <form action="{{ $formAction }}" method="POST" id="purchaseForm">
        @csrf
        @if(isset($draft))
            @method('PUT')       
        @endif
    {{-- ✅ END: DYNAMIC FORM ACTION & METHOD --}}

          

        <div class="form-card">
            <div class="invoice-section">
                <div class="left-container">
                    <div class="row">
                        <div class="col">
                            <label>Supplier Name</label>
                            <div class="input-group customer-name-wrapper">
                                <input type="hidden" name="supplier_id" id="supplier_id" value="{{ old('supplier_id', $defaultSupplier->id ?? '') }}">
                                <input type="text" name="supplier_name" placeholder="Search..." autocomplete="off" class="cust-item-search" value="{{ old('supplier_name', $defaultSupplier->name ?? 'Cash') }}">
                                <div class="search-results" id="supplier-results"></div>
                                <a href="{{ route('supplier.index')}}" class="add-icon" title="Add New Supplier">
                                    <i class="bi bi-plus-circle-fill"></i>
                                </a>
                            </div>
                        </div>
                        <div class="col">
                            <label>Purchase Date</label>
                            <input type="date" name="purchase_date" value="{{ old('purchase_date', $draft->purchase_date ?? now()->toDateString()) }}">
                        </div>
                    </div>

                    
    

                    <div class="row">
                        <div class="col">
                            <label>Supplier Phone</label>
                            <input type="text" name="supplier_phone" id="supplier_phone" placeholder="Phone" value="{{ old('supplier_phone', $defaultSupplier->phone ?? 'xxxxxxxxxx') }}">
                        </div>
                        <div class="col">
                            <label>Due Date</label>
                            <input type="date" name="due_date" id="due_date" value="{{ old('due_date', $draft->due_date ?? now()->toDateString()) }}">
                        </div>
                    </div>

                    <?php /*
                    {{-- ✅ START: NEW/MODIFIED FIELDS FOR GRN WORKFLOW --}}
                    <div class="row">
                        <div class="col">
                            <label>Supplier Invoice No.</label>
                            <input type="text" name="supplier_invoice_no" placeholder="Enter invoice number from supplier's bill" value="{{ old('supplier_invoice_no', $draft->supplier_invoice_no ?? '') }}" required>
                        </div>
                        <div class="col">
                            <label>Create from GRN (Optional)</label>
                            <div class="input-group">
                                <input type="hidden" name="grn_ids_json" id="grn_ids_input"> {{-- Will hold JSON array of IDs --}}
                                <input type="text" id="grn-search" placeholder="Search by GRN Number..." autocomplete="off">
                                <div class="search-results" id="grn-results"></div>
                            </div>
                        </div>
                    </div>
                    <div class="grn-references-container" id="grn-references-display">
                        {{-- Selected GRN tags will be injected here by JavaScript --}}
                    </div>
                    {{-- ✅ END: NEW/MODIFIED FIELDS --}}

                    */ ?>
                    {{-- ✅ START: MODIFIED GRN WORKFLOW SECTION --}}
                    <div class="row">
                        <div class="col">
                            <label>Supplier Invoice No.</label>
                            <input type="text" name="supplier_invoice_no" placeholder="Enter invoice number from supplier's bill" value="{{ old('supplier_invoice_no', $draft->supplier_invoice_no ?? '') }}" required>
                        </div>
                        <div class="col">
                            <label>Create from GRN (Optional)</label>
                            <div class="input-group">
                                {{-- This hidden input is still useful for form submission --}}
                                <input type="hidden" name="grn_ids_json" id="grn_ids_input">
                                
                                {{-- REPLACE the text input with this select dropdown --}}
                                <select id="grn-select" class="cust-item-search" disabled>
                                    <option value="">Select a supplier first...</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="grn-references-container" id="grn-references-display">
                        {{-- Selected GRN tags will be injected here by JavaScript --}}
                    </div>
                    {{-- ✅ END: MODIFIED GRN WORKFLOW SECTION --}}

                </div>


                <div class="right-container">
                    <div class="total-box">
                        <label>Total Purchase Amount</label>
                        <div class="total-amount" id="live-total">0.00 {{ $currencySymbol }}</div>
                    </div>
                </div>
            </div>

            {{-- Items Header --}}
            <div class="row-old row-header">
                <div>Item Code</div><div>Quantity</div><div>Unit Price</div><div>Tax</div><div>Discount</div><div>Total</div><div></div>
            </div>

            {{-- Items List --}}
            
            {{-- ✅ MODIFIED: This container is now ONLY for the active, new item row --}}
            <div id="item-container">
                {{-- If we are NOT editing a draft, show one blank row here --}}
                @if(!isset($draft) || !$draft->items->count())
                    <div class="row-old item-row">
                        <input type="hidden" name="items[0][item_code]" class="item-id">
                        <div class="input-group">
                            <input type="text" name="items[0][name]" class="item-search" placeholder="search..." autocomplete="off">
                            <div class="search-results item-results"></div>
                        </div>
                        <input type="number" name="items[0][quantity]" class="qty" value="1" min="1">
                        <input type="text" name="items[0][unit_price]" placeholder="Unit Price ({{ $currencySymbol }})">
                        <input type="text" name="items[0][tax]" placeholder="Tax">
                        <div class="discount-wrapper">
                            <input type="text" placeholder="Discount ({{ $currencySymbol }})" 
                                class="discount" value="0" data-discount-mode="price">
                            <input type="hidden" name="items[0][discount]" class="final-discount-value" value="0">
                            <i class="bi bi-percent discount-mode-toggle" title="Switch to Percentage Discount"></i>
                        </div>
                        <div class="total-with-remove">
                            <input type="text" name="items[0][total]" placeholder="Total ({{ $currencySymbol }})" readonly>
                             {{-- ✅ NEW: Added the edit button structure (hidden by default) --}}
                            <button type="button" class="btn info edit-row" title="Edit Item"><i class="bi bi-pencil-fill"></i></button>
                            <button type="button" class="btn danger remove-row"><i class="bi bi-x-lg"></i></button>
                        </div>
                    </div>
                @endif
            </div>

             {{-- ✅ START: ADD THIS WARNINGS CONTAINER --}}
            <div id="price-warnings-container" class="price-warnings" style="display: none;">
                {{-- Warning messages will be injected here by JavaScript --}}
            </div>
            {{-- ✅ END: ADD THIS WARNINGS CONTAINER --}}


           {{-- <button type="button" id="add-item" class="btn success add-btn"><i class="bi bi-plus-circle"></i> Add Item</button>--}}

           

            {{-- ✅ MODIFICATION: This bar will be hidden when a GRN is selected --}}
            <div class="form-actions-bar" id="manual-actions-bar">
                <button type="button" id="add-item" class="btn success add-btn">
                    <i class="bi bi-plus-circle"></i> Add Item
                </button>
                <a href="{{ route('inventories.create') }}" class="btn btn-primary add-btn" target="_blank">
                    <i class="bi bi-box-seam"></i> Add New Product
                </a>
            </div>

            {{-- ✅ NEW: This container is for previously added items --}}
            <div id="added-items-container">
                {{-- If we ARE editing a draft, loop through the items here --}}
                @if(isset($draft) && $draft->items->count())
                    @foreach($draft->items as $idx => $item)
                        {{-- Note: This is a simplified version. You should replace this with your full draft item row structure --}}
                        <div class="row-old item-row">
                            <input type="hidden" name="items[{{ $idx }}][item_code]" class="item-id" value="{{ $item->item_code }}">
                            <div class="input-group">
                                {{--<input type="text" name="items[{{ $idx }}][name]" class="item-search" value="{{ $item->inventory->item_code ?? '' }}" autocomplete="off">--}}
                                <input type="text" name="items[{{ $idx }}][name]" class="item-search" value="{{ isset($item->inventory) ? $item->inventory->item_code . ' - ' . $item->inventory->name : '' }}" autocomplete="off">
                                <div class="search-results item-results"></div>
                            </div>
                            <input type="number" name="items[{{ $idx }}][quantity]" class="qty" value="{{ $item->quantity }}" min="1">
                            <input type="text" name="items[{{ $idx }}][unit_price]" value="{{ number_format($item->unit_price, 2, '.', '') }}">
                            <input type="text" name="items[{{ $idx }}][tax]" value="{{ $item->tax }}">
                            <div class="discount-wrapper">
                                <input type="text" placeholder="Discount ({{ $currencySymbol }})" class="discount" value="{{ number_format($item->discount, 2, '.', '') }}" data-discount-mode="price">
                                <input type="hidden" name="items[{{ $idx }}][discount]" class="final-discount-value" value="{{ number_format($item->discount, 2, '.', '') }}">
                                <i class="bi bi-percent discount-mode-toggle" title="Switch to Percentage Discount"></i>
                            </div>
                            <div class="total-with-remove">
                                <input type="text" name="items[{{ $idx }}][total]" value="{{ number_format($item->total, 2, '.', '') }}" readonly>
                                {{-- ✅ NEW: Added the edit button, visible by default for draft items --}}
                                <button type="button" class="btn info edit-row" title="Edit Item" style="display: inline-block;"><i class="bi bi-pencil-fill"></i></button>
                                <button type="button" class="btn danger remove-row"><i class="bi bi-x-lg"></i></button>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>



            <!-- Summary Modal Trigger -->
            <button type="button" id="open-summary-modal" class="btn success add-btn" style="display: none;">
                <i class="bi bi-plus-circle"></i>
            </button>
        </div>

        <!-- Summary Modal -->
        <div id="invoice-summary-modal" class="modal-overlay">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>Invoice Summary</h3>
                    <button type="button" class="close-modal" id="close-summary-modal">&times;</button>
                </div>

                <div class="invoice-total">
                    Invoice Total: {{ $currencySymbol }}. <span id="modal-invoice-total">0.00</span>
                </div>

                <div class="modal-body">
                    <div class="modal-row">
                        <label>Discount</label>
                        <input type="number" name="summary_discount" placeholder="0" min="0" step="0.01" value="{{ old('summary_discount', isset($draft) ? $draft->cash_discount ?? 0 : 0) }}">
                    </div>
                    <div class="modal-row">
                        <label>Subtotal</label>
                        <input type="text" name="summary_subtotal" readonly>
                    </div>
                    <div class="modal-row">
                        <label>Cash</label>
                        <input type="number" name="summary_cash" placeholder="0">
                    </div>
                    <div class="modal-row">
                        <label>Balance</label>
                        <input type="text" name="summary_balance" readonly>
                    </div>
                    <!-- ================= START: NEW BANK PAYMENT TOGGLE & FIELDS ================= -->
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
                            <select name="bank_account_id">
                                <option value="">Select a bank...</option>
                                {{-- Loop through bank accounts passed from the controller --}}
                                @foreach($bankAccounts as $account)
                                    @if($account->name !== 'Cash')
                                        <option value="{{ $account->id }}">{{ $account->name }} ({{ $account->account_type }})</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        <div class="modal-row">
                            <label>Reference ID</label>
                            <input type="text" name="reference_id" placeholder="Cheque No / Ref ID">
                        </div>
                    </div>
                    <!-- ================== END: NEW BANK PAYMENT TOGGLE & FIELDS ================== -->


                    <div class="modal-actions">
                        
                        
                        {{-- ✅ START: DYNAMIC BUTTONS --}}
                        <button type="submit" name="action" value="generate" class="btn primary">
                            @if(isset($draft) && $draft instanceof \App\Models\Order)
                                Update Invoice
                            @elseif(isset($draft))
                                Generate to Invoice
                            @else
                                Generate Invoice
                            @endif
                        </button>

                        @if(!isset($draft) || !($draft instanceof \App\Models\Order))
                            <button type="submit" name="action" value="draft" class="btn secondary">
                                {{ isset($draft) ? 'Update Draft' : 'Save Draft' }}
                            </button>
                        @endif
                        {{-- ✅ END: DYNAMIC BUTTONS --}}

                        

                    </div>
                </div>
            </div>
        </div>

    </form>
</div>

{{-- ✅ START: Floating Action Button HTML --}}
<button type="button" id="fab-summary-button" class="fab" title="Open Summary">
    <i class="bi bi-plus-lg"></i>
</button>
{{-- ✅ END: Floating Action Button HTML --}}

{{-- ADD THIS: Cost Price Selection Modal --}}
<div id="cost-choice-modal" class="modal-overlay" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="cost-modal-title">Choose a Cost Price</h3>
            <button type="button" class="close-modal" id="close-cost-modal">&times;</button>
        </div>
        <div class="modal-body" id="cost-options">
            {{-- Cost price buttons will be dynamically inserted here by JavaScript --}}
        </div>
    </div>
</div>

@endsection

@push('scripts')
{{-- =================================================================== --}}
{{-- ✅ START: SINGLE, UNIFIED, AND COMPLETE SCRIPT BLOCK              --}}
{{-- =================================================================== --}}
<script>
document.addEventListener('DOMContentLoaded', function() {
    
    // ===================================================================
    // SECTION 1: GLOBAL VARIABLES & ELEMENT REFERENCES
    // ===================================================================
    let itemIndex = {{ (isset($draft) && $draft->items) ? $draft->items->count() : 1 }};
    const currencySymbol = @json($currencySymbol);
    let availableGrns = []; // ✅ NEW: To store full GRN objects for the selected supplier


    // Form-wide elements
    const form = document.getElementById('purchaseForm');
    const itemContainer = document.getElementById('item-container');
    const addedItemsContainer = document.getElementById('added-items-container');
    const manualActionsBar = document.getElementById('manual-actions-bar');

    // Supplier search elements
    const supplierNameInput = document.querySelector('input[name="supplier_name"]');
    const supplierIdInput = document.getElementById('supplier_id');
    const supplierPhoneInput = document.getElementById('supplier_phone');
    const supplierResults = document.getElementById('supplier-results');

     // ✅ MODIFIED: GRN elements
    const grnSelect = document.getElementById('grn-select'); // Reference to the new dropdown
    const grnDisplayContainer = document.getElementById('grn-references-display');
    let selectedGrnIds = [];

    // GRN search elements
    // const grnSearchInput = document.getElementById('grn-search');
    // const grnResultsContainer = document.getElementById('grn-results');
    // const grnDisplayContainer = document.getElementById('grn-references-display');
    // let selectedGrnIds = [];

    // ✅✅✅ POINT #2 OF THE PLAN (FRONTEND) ✅✅✅
    // Get a reference to the draft button
    const draftButton = document.querySelector('button[name="action"][value="draft"]');

    // ===================================================================
    // SECTION 2: CORE CALCULATION & UTILITY FUNCTIONS
    // ===================================================================
    
    function updateLiveTotal() {
        let total = 0;
        document.querySelectorAll('#item-container .item-row, #added-items-container .item-row').forEach(row => {
            const totalInput = row.querySelector('input[name$="[total]"]');
            if (totalInput && totalInput.value) {
                total += parseFloat(totalInput.value) || 0;
            }
        });
        
        document.getElementById('live-total').innerText = total.toFixed(2) + ' ' + currencySymbol;
        
        const modalTotal = document.getElementById('modal-invoice-total');
        if (modalTotal) {
            modalTotal.textContent = total.toFixed(2);
        }

        // ✅ CRITICAL FIX: Always recalculate summary fields after total changes
        calculateSummaryFields();
    }
    
    function calculateRowTotal(row) {
        const qtyInput = row.querySelector('.qty');
        const priceInput = row.querySelector('[name$="[unit_price]"]');
        const taxInput = row.querySelector('[name$="[tax]"]');
        const discountInput = row.querySelector('.discount');
        const totalInput = row.querySelector('[name$="[total]"]');
        
        let finalDiscountInput = row.querySelector('.final-discount-value');
        if (!finalDiscountInput && discountInput) {
            finalDiscountInput = document.createElement('input');
            finalDiscountInput.type = 'hidden';
            finalDiscountInput.className = 'final-discount-value';
            if(discountInput.name) {
                finalDiscountInput.name = discountInput.name; 
                discountInput.name = ''; 
            }
            row.appendChild(finalDiscountInput);
        }

        const qty = parseFloat(qtyInput?.value) || 0;
        const price = parseFloat(priceInput?.value) || 0;
        const taxPct = parseFloat(taxInput?.value) || 0;
        const discountValue = parseFloat(discountInput?.value) || 0;
        const discountMode = discountInput?.dataset.discountMode || 'price';

        const itemSubtotal = qty * price;
        let totalDiscountAmount = 0;

        if (discountMode === 'price') {
            totalDiscountAmount = discountValue * qty;
        } else {
            totalDiscountAmount = itemSubtotal * (discountValue / 100);
        }
        
        if(finalDiscountInput) finalDiscountInput.value = totalDiscountAmount.toFixed(2);

        const taxableAmount = itemSubtotal;
        const taxAmount = taxableAmount * (taxPct / 100);
        const finalTotal = (itemSubtotal + taxAmount) - totalDiscountAmount;

        if(totalInput) totalInput.value = finalTotal.toFixed(2);
        
        updateLiveTotal();
    }

    
    function calculateSummaryFields() {
        let total = 0;
        document.querySelectorAll('#item-container .item-row, #added-items-container .item-row').forEach(row => {
            const totalInput = row.querySelector('input[name$="[total]"]');
            if (totalInput && totalInput.value) {
                total += parseFloat(totalInput.value) || 0;
            }
        });

        document.getElementById('modal-invoice-total').textContent = total.toFixed(2);
        document.getElementById('live-total').textContent = total.toFixed(2) + ' ' + currencySymbol;

        const discount = parseFloat(document.querySelector('[name="summary_discount"]').value || 0);
        const cash = parseFloat(document.querySelector('[name="summary_cash"]').value || 0);

        const subtotal = total - discount;
        // ✅ CRITICAL FIX: Ensure the summary_subtotal input is always updated
        const summarySubtotalInput = document.querySelector('[name="summary_subtotal"]');
        if (summarySubtotalInput) {
            summarySubtotalInput.value = subtotal.toFixed(2);
        }

        const balance = subtotal - cash;
        document.querySelector('[name="summary_balance"]').value = balance.toFixed(2);
    }

    function toggleDiscountMode(icon) {
        const wrapper = icon.closest('.discount-wrapper');
        const input = wrapper.querySelector('.discount');
        const currentMode = input.dataset.discountMode;
        if (currentMode === 'price') {
            input.dataset.discountMode = 'percentage';
            input.placeholder = 'Discount (%)';
            icon.classList.remove('bi-percent');
            icon.classList.add('bi-cash-coin');
            icon.title = 'Switch to Price Discount';
        } else {
            input.dataset.discountMode = 'price';
            input.placeholder = `Discount (${currencySymbol})`;
            icon.classList.remove('bi-cash-coin');
            icon.classList.add('bi-percent');
            icon.title = 'Switch to Percentage Discount';
        }
        calculateRowTotal(wrapper.closest('.item-row'));
    }

    // ===================================================================
    // SECTION 3: GRN WORKFLOW LOGIC
    // ===================================================================
    
    // grnSearchInput.addEventListener('input', function() {
    //     const query = this.value.trim();
    //     const supplierId = supplierIdInput.value;
    //     grnResultsContainer.innerHTML = '';

    //     if (!supplierId) {
    //         grnResultsContainer.innerHTML = `<div class="result-item-error">Please select a supplier first.</div>`;
    //         return;
    //     }
    //     if (query.length < 2) return;

    //     fetch(`{{ route('grns.searchForInvoice') }}?q=${encodeURIComponent(query)}&supplier_id=${supplierId}`)
    //         .then(response => response.json())
    //         .then(data => {
    //             grnResultsContainer.innerHTML = '';
    //             if (data.length === 0) {
    //                 grnResultsContainer.innerHTML = `<div class="result-item-error">No matching & uninvoiced GRNs found.</div>`;
    //                 return;
    //             }
    //             data.forEach(grn => {
    //                 if (selectedGrnIds.includes(grn.id)) return;
    //                 const div = document.createElement('div');
    //                 div.className = 'result-item';
    //                 div.textContent = `${grn.grn_number}`;
    //                 div.addEventListener('click', () => selectGRN(grn));
    //                 grnResultsContainer.appendChild(div);
    //             });
    //         });
    // });

    
    // function selectGRN(grn) {
    //     if (selectedGrnIds.length === 0) {
    //         lockForGrnMode(grn.purchase_order.supplier.id, grn.purchase_order.supplier.name);

    //         // ✅✅✅ POINT #2 OF THE PLAN (FRONTEND) ✅✅✅
    //         // Disable the draft button as soon as the first GRN is selected
    //         if (draftButton) {
    //             draftButton.disabled = true;
    //             draftButton.style.display = 'none'; // Hide it completely
    //         }
    //     }
    //     if (selectedGrnIds.includes(grn.id)) return;

    //     selectedGrnIds.push(grn.id);
    //     updateHiddenGrnInput();

    //     grn.items.forEach(grnItem => {
    //         const poItem = grn.purchase_order.items.find(pi => pi.inventory_id === grnItem.inventory_id);
    //         if (poItem) {
    //             addGrnItemToTable(grnItem, poItem, grn.grn_number);
    //         }
    //     });
        
    //     addGrnTag(grn);
        
    //     grnSearchInput.value = '';
    //     grnResultsContainer.innerHTML = '';
    //     // ✅ CRITICAL FIX: Call updateLiveTotal() AFTER adding all items from the GRN
    //     updateLiveTotal();
    // }


    // function lockForGrnMode(supplierId, supplierName) {
    //     supplierNameInput.value = supplierName;
    //     supplierIdInput.value = supplierId;
    //     supplierNameInput.readOnly = true;
    //     supplierNameInput.classList.add('grn-locked');
    //     const addIcon = supplierNameInput.closest('.input-group').querySelector('.add-icon');
    //     if (addIcon) addIcon.style.display = 'none';

    //     itemContainer.innerHTML = '';
    //     addedItemsContainer.innerHTML = '';
    //     if (manualActionsBar) manualActionsBar.style.display = 'none';
    // }

    

    // // ✅✅✅ THE DEFINITIVE JAVASCRIPT FIX ✅✅✅
    // function addGrnItemToTable(grnItem, poItem, grnNumber) {
    //     const newRow = document.createElement('div');
    //     newRow.className = 'row-old item-row';
        
    //     const qty = parseFloat(grnItem.quantity_received);
    //     const price = parseFloat(poItem.unit_price);
    //     const tax = parseFloat(poItem.tax_percentage);
    //     const perItemDiscount = poItem.quantity > 0 ? (parseFloat(poItem.discount_amount) / parseFloat(poItem.quantity)) : 0;
    //     const discount = qty * perItemDiscount;

    //     const itemSubtotal = qty * price;
    //     const taxAmount = itemSubtotal * (tax / 100);
    //     const itemTotal = (itemSubtotal + taxAmount) - discount;

    //     // **THE CRITICAL CHANGE IS HERE**
    //     // We now correctly use the `itemIndex` variable to ensure the array is `items[0]`, `items[1]`, etc.
    //     newRow.innerHTML = `
    //         <div class="input-group"><input type="text" value="${grnItem.inventory.name} (from ${grnNumber})" readonly></div>
    //         <input type="text" class="qty" value="${qty.toFixed(2)}" readonly>
    //         <input type="text" value="${price.toFixed(2)}" readonly>
    //         <input type="text" value="${tax.toFixed(2)}" readonly>
    //         <div class="discount-wrapper"><input type="text" value="${discount.toFixed(2)}" readonly></div>
    //         <div class="total-with-remove">
    //             <input type="text" name="items[${itemIndex}][total]" value="${itemTotal.toFixed(2)}" readonly>
    //         </div>
            
    //         <input type="hidden" name="items[${itemIndex}][item_code]" value="${grnItem.inventory_id}">
    //         <input type="hidden" name="items[${itemIndex}][quantity]" value="${qty}">
    //         <input type="hidden" name="items[${itemIndex}][unit_price]" value="${price}">
    //         <input type="hidden" name="items[${itemIndex}][tax]" value="${tax}">
    //         <input type="hidden" name="items[${itemIndex}][discount]" value="${discount}">
    //     `;
        
    //     addedItemsContainer.appendChild(newRow);
    //     itemIndex++; // Increment index for the next item
    // }
    

    // function addGrnTag(grn) {
    //     const tag = document.createElement('div');
    //     tag.className = 'grn-reference-tag';
    //     tag.dataset.grnId = grn.id;
    //     tag.innerHTML = `<span>${grn.grn_number}</span>`;
    //     grnDisplayContainer.appendChild(tag);
    // }
    
    // function updateHiddenGrnInput() {
    //     form.querySelectorAll('input[name="grn_ids[]"]').forEach(el => el.remove());
    //     selectedGrnIds.forEach(id => {
    //         const input = document.createElement('input');
    //         input.type = 'hidden';
    //         input.name = 'grn_ids[]';
    //         input.value = id;
    //         form.appendChild(input);
    //     });
    // }

    // ===================================================================
    // SECTION 3: GRN WORKFLOW LOGIC (THIS SECTION IS REWRITTEN)
    // ===================================================================

    /**
     * ✅ NEW: Fetches available GRNs when a supplier is selected and populates the dropdown.
     */
    function fetchGrnsForSupplier(supplierId) {
        grnSelect.disabled = true;
        grnSelect.innerHTML = '<option value="">Loading GRNs...</option>';
        availableGrns = []; // Clear previous supplier's GRNs

        // fetch(`{{ url('/grns/for-supplier') }}/${supplierId}`)
        // ✅✅✅ FIX #1: Use the route() helper for a reliable URL ✅✅✅
        // This is better than hardcoding the URL. It will always be correct.
        const url = `{{ route('grns.forSupplier', ['supplier' => ':id']) }}`.replace(':id', supplierId);

        fetch(url) // Use the correctly generated URL
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                availableGrns = data; // Store the full GRN objects
                grnSelect.innerHTML = ''; // Clear loading message

                if (data.length > 0) {
                    grnSelect.innerHTML = '<option value="">-- Select a GRN to add items --</option>';
                    data.forEach(grn => {
                        const option = document.createElement('option');
                        option.value = grn.id;
                        option.textContent = `${grn.grn_number} (Dated: ${new Date(grn.received_date).toLocaleDateString()})`;
                        grnSelect.appendChild(option);
                    });
                    grnSelect.disabled = false;
                } else {
                    grnSelect.innerHTML = '<option value="">No uninvoiced GRNs found</option>';
                }
            })
            .catch(error => {
                console.error('Error fetching GRNs:', error);
                grnSelect.innerHTML = '<option value="">Error loading GRNs</option>';
            });
    }
    
    /**
     * ✅ NEW: Event listener for the GRN dropdown.
     */
    grnSelect.addEventListener('change', function() {
        const selectedGrnId = parseInt(this.value, 10);
        if (!selectedGrnId) return;

        // Find the full GRN object from our stored array
        const selectedGrn = availableGrns.find(grn => grn.id === selectedGrnId);
        
        if (selectedGrn) {
            selectGRN(selectedGrn);
            // Reset the dropdown to allow selecting another GRN
            this.value = ''; 
        }
    });


    // The rest of the GRN functions are REUSED from your original script.
    // They are called by the new event listener above.

    function selectGRN(grn) {
        if (selectedGrnIds.length === 0) {
            lockForGrnMode(grn.purchase_order.supplier.id, grn.purchase_order.supplier.name);
            const draftButton = document.querySelector('button[name="action"][value="draft"]');
            if (draftButton) {
                draftButton.disabled = true;
                draftButton.style.display = 'none';
            }
        }
        if (selectedGrnIds.includes(grn.id)) {
            alert(`GRN ${grn.grn_number} has already been added.`);
            return;
        };

        selectedGrnIds.push(grn.id);
        updateHiddenGrnInput();

        grn.items.forEach(grnItem => {
            const poItem = grn.purchase_order.items.find(pi => pi.inventory_id === grnItem.inventory_id);
            if (poItem) {
                addGrnItemToTable(grnItem, poItem, grn.grn_number);
            }
        });
        
        addGrnTag(grn);
        updateLiveTotal();
    }

    function lockForGrnMode(supplierId, supplierName) {
        supplierNameInput.value = supplierName;
        supplierIdInput.value = supplierId;
        supplierNameInput.readOnly = true;
        supplierNameInput.classList.add('grn-locked');
        const addIcon = supplierNameInput.closest('.input-group').querySelector('.add-icon');
        if (addIcon) addIcon.style.display = 'none';
        itemContainer.innerHTML = '';
        addedItemsContainer.innerHTML = '';
        if (manualActionsBar) manualActionsBar.style.display = 'none';
    }

    function addGrnItemToTable(grnItem, poItem, grnNumber) {
        // This function remains exactly the same as your working version
        const newRow = document.createElement('div');
        newRow.className = 'row-old item-row';
        const qty = parseFloat(grnItem.quantity_received);
        const price = parseFloat(poItem.unit_price);
        const tax = parseFloat(poItem.tax_percentage);
        const perItemDiscount = poItem.quantity > 0 ? (parseFloat(poItem.discount_amount) / parseFloat(poItem.quantity)) : 0;
        const discount = qty * perItemDiscount;
        const itemSubtotal = qty * price;
        const taxAmount = itemSubtotal * (tax / 100);
        const itemTotal = (itemSubtotal + taxAmount) - discount;
        newRow.innerHTML = `
            <div class="input-group"><input type="text" value="${grnItem.inventory.name} (from ${grnNumber})" readonly></div>
            <input type="text" class="qty" value="${qty.toFixed(2)}" readonly>
            <input type="text" value="${price.toFixed(2)}" readonly>
            <input type="text" value="${tax.toFixed(2)}" readonly>
            <div class="discount-wrapper"><input type="text" value="${discount.toFixed(2)}" readonly></div>
            <div class="total-with-remove">
                <input type="text" name="items[${itemIndex}][total]" value="${itemTotal.toFixed(2)}" readonly>
            </div>
            <input type="hidden" name="items[${itemIndex}][item_code]" value="${grnItem.inventory_id}">
            <input type="hidden" name="items[${itemIndex}][quantity]" value="${qty}">
            <input type="hidden" name="items[${itemIndex}][unit_price]" value="${price}">
            <input type="hidden" name="items[${itemIndex}][tax]" value="${tax}">
            <input type="hidden" name="items[${itemIndex}][discount]" value="${discount}">
        `;
        addedItemsContainer.appendChild(newRow);
        itemIndex++;
    }

    function addGrnTag(grn) {
        const tag = document.createElement('div');
        tag.className = 'grn-reference-tag';
        tag.dataset.grnId = grn.id;
        tag.innerHTML = `<span>${grn.grn_number}</span>`;
        grnDisplayContainer.appendChild(tag);
    }
    
    function updateHiddenGrnInput() {
        form.querySelectorAll('input[name="grn_ids[]"]').forEach(el => el.remove());
        selectedGrnIds.forEach(id => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'grn_ids[]';
            input.value = id;
            form.appendChild(input);
        });
    }

    // ===================================================================
    // SECTION 4: MANUAL WORKFLOW & OTHER EVENT LISTENERS (ALL PREVIOUS LOGIC)
    // ===================================================================

    // --- Add Item Manually ---
    document.getElementById('add-item').addEventListener('click', () => {
        const activeContainer = document.getElementById('item-container');
        const addedContainer = document.getElementById('added-items-container');
        const currentRow = activeContainer.querySelector('.item-row');
        
        if (currentRow) {
            const currentItemInput = currentRow.querySelector('.item-id');
            if (!currentItemInput || !currentItemInput.value) {
                alert('Please select an item before adding a new one.');
                currentRow.querySelector('.item-search').focus();
                return;
            }
            currentRow.querySelectorAll('input:not([type=hidden]), select').forEach(input => input.readOnly = true);
            const searchInput = currentRow.querySelector('.item-search');
            if (searchInput) {
                searchInput.style.border = 'none';
                searchInput.style.backgroundColor = 'transparent';
            }
            const discountToggle = currentRow.querySelector('.discount-mode-toggle');
            if(discountToggle) discountToggle.style.display = 'none';
            const editBtn = currentRow.querySelector('.edit-row');
            if (editBtn) editBtn.style.display = 'inline-block';
            addedContainer.prepend(currentRow);
        }

        const newRow = document.createElement('div');
        newRow.className = 'row-old item-row';
        newRow.innerHTML = `
            <input type="hidden" name="items[${itemIndex}][item_code]" class="item-id">
            <div class="input-group">
                <input type="text" name="items[${itemIndex}][name]" class="item-search" placeholder="Search..." autocomplete="off">
                <div class="search-results item-results"></div>
            </div>
            <input type="number" name="items[${itemIndex}][quantity]" class="qty" value="1" min="1">
            <input type="text" name="items[${itemIndex}][unit_price]" placeholder="Unit Price (${currencySymbol})">
            <input type="text" name="items[${itemIndex}][tax]" placeholder="Tax">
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
        
        activeContainer.innerHTML = ''; 
        activeContainer.appendChild(newRow);
        newRow.querySelector('.item-search').focus();
        itemIndex++;
    });

    // --- Supplier Search ---
    supplierNameInput.addEventListener('input', function () {
        const q = this.value.trim();
        if (this.readOnly) return;
        supplierResults.innerHTML = '';
        if (q.length < 2) return;
        fetch(`/search/suppliers?search=${encodeURIComponent(q)}`)
            .then(res => res.json())
            .then(arr => {
                supplierResults.innerHTML = '';
                arr.forEach(s => {
                    const d = document.createElement('div');
                    d.className = 'result-item';
                    d.innerText = s.name;
                    d.addEventListener('click', () => {
                        supplierNameInput.value = s.name;
                        supplierPhoneInput.value = s.phone;
                        supplierIdInput.value = s.id;
                        supplierResults.innerHTML = '';

                        // ✅ THIS IS THE TRIGGER!
                        // When a supplier is selected, fetch their GRNs.
                        fetchGrnsForSupplier(s.id); 
                    });
                    supplierResults.appendChild(d);
                });
            });
    });
    
    // --- Delegated Click Listeners ---
    document.addEventListener('click', function(e) {
        if (e.target.closest('.remove-row')) {
            const rowToRemove = e.target.closest('.item-row');
            const itemId = rowToRemove.dataset.itemId;
            if (itemId) {
                const warningsContainer = document.getElementById('price-warnings-container');
                const warningToRemove = warningsContainer.querySelector(`[data-warning-for="${itemId}"]`);
                if (warningToRemove) {
                    warningToRemove.remove();
                }
                if (warningsContainer.children.length === 0) {
                    warningsContainer.style.display = 'none';
                }
            }
            rowToRemove.remove();
            updateLiveTotal();
        }

        if (e.target.closest('.edit-row')) {
            const editBtn = e.target.closest('.edit-row');
            const rowToEdit = editBtn.closest('.item-row');
            if (!rowToEdit) return;
            const activeContainer = document.getElementById('item-container');
            const currentActiveRow = activeContainer.querySelector('.item-row');
            if (currentActiveRow) currentActiveRow.remove();
            
            rowToEdit.querySelectorAll('input:not([type=hidden]), select').forEach(input => input.readOnly = false);
            const searchInput = rowToEdit.querySelector('.item-search');
            if (searchInput) {
                searchInput.style.border = '';
                searchInput.style.backgroundColor = '';
            }
            const discountToggle = rowToEdit.querySelector('.discount-mode-toggle');
            if (discountToggle) discountToggle.style.display = 'inline-block';
            editBtn.style.display = 'none';
            activeContainer.appendChild(rowToEdit);
            if(searchInput) searchInput.focus();
            updateLiveTotal();
        }

        if (e.target.classList.contains('discount-mode-toggle')) {
            toggleDiscountMode(e.target);
        }

        if (e.target.id === 'purchase-history') {
            window.location.href = "{{ route('purchase.history') }}";
        }

        if (e.target.id === 'close-summary-modal' || e.target.id === 'close-cost-modal') {
            e.target.closest('.modal-overlay').style.display = 'none';
        }

        if (e.target.id === 'open-summary-modal' || e.target.closest('#fab-summary-button')) {
            document.getElementById('invoice-summary-modal').style.display = 'flex';
            calculateSummaryFields();
            setTimeout(() => document.querySelector('input[name="summary_discount"]')?.focus(), 100);
        }
    });

    // --- Delegated Input Listeners ---
    document.addEventListener('input', function(e) {
        if (e.target.closest('.item-row') && !e.target.readOnly) {
            calculateRowTotal(e.target.closest('.item-row'));
        }
        if (e.target.name === 'summary_discount' || e.target.name === 'summary_cash') {
            calculateSummaryFields();
        }
        if (e.target.classList.contains('item-search')) {
            const q = e.target.value.trim();
            const box = e.target.closest('.input-group').querySelector('.item-results');
            if (q.length < 2) { box.innerHTML = ''; return; }
            fetch(`/search/items?q=${encodeURIComponent(q)}&context=purchase`)
                .then(res => res.json())
                .then(arr => {
                    box.innerHTML = '';
                    arr.forEach(item => {
                        const d = document.createElement('div');
                        d.className = 'result-item';
                        let stockClass = item.stock_quantity > 20 ? 'text-success' : (item.stock_quantity > 0 ? 'text-warning' : 'text-danger');
                        d.innerHTML = `<div class="item-info"><strong>${item.item_code}</strong> - ${item.name}</div><div class="item-stock ${stockClass}">Stock: ${item.stock_quantity}</div>`;
                        d.itemData = item;
                        d.addEventListener('click', () => {
                            const row = e.target.closest('.item-row');
                            const itemData = d.itemData;
                            row.dataset.itemId = itemData.id;
                            row.dataset.itemCode = itemData.item_code;
                            row.dataset.retailPrice = itemData.retail_price;
                            row.dataset.wholesalePrice = itemData.wholesale_price;
                            row.querySelector('.item-id').value = itemData.id;
                            e.target.value = `${itemData.item_code} - ${itemData.name}`;
                            row.querySelector('[name$="[unit_price]"]').value = itemData.unit_price;
                            row.querySelector('[name$="[tax]"]').value = itemData.tax;
                            checkAndDisplayPriceWarning(row);
                            calculateRowTotal(row);
                            box.innerHTML = '';
                            handleCostSelection(row, itemData);
                        });
                        box.appendChild(d);
                    });
                });
        }
        if (e.target.matches('.item-row [name$="[unit_price]"]')) {
            const row = e.target.closest('.item-row');
            if (row.dataset.itemId) {
                checkAndDisplayPriceWarning(row);
            }
        }
    });

    // --- All other functions from your original script ---
    function checkAndDisplayPriceWarning(itemRow) {
        const warningsContainer = document.getElementById('price-warnings-container');
        const itemId = itemRow.dataset.itemId;
        const existingWarning = warningsContainer.querySelector(`[data-warning-for="${itemId}"]`);
        if (existingWarning) existingWarning.remove();
        const itemCode = itemRow.dataset.itemCode;
        const retailPrice = parseFloat(itemRow.dataset.retailPrice);
        const wholesalePrice = parseFloat(itemRow.dataset.wholesalePrice);
        const currentCost = parseFloat(itemRow.querySelector('[name$="[unit_price]"]').value);
        if (isNaN(currentCost)) {
            if (warningsContainer.children.length === 0) warningsContainer.style.display = 'none';
            return;
        }
        let warnings = [];
        if (currentCost > retailPrice) warnings.push(`Cost is higher than Retail Price.`);
        if (currentCost > wholesalePrice) warnings.push(`Cost is higher than Wholesale Price.`);
        if (warnings.length > 0) {
            let editUrl = "{{ route('inventories.edit', ['id' => ':id']) }}".replace(':id', itemId);
            let warningHtml = `For item <strong>${itemCode}</strong>: ${warnings.join(' ')} <a href="${editUrl}" target="_blank">Edit Item</a>`;
            const warningElement = document.createElement('div');
            warningElement.className = 'price-warning-item';
            warningElement.dataset.warningFor = itemId;
            warningElement.innerHTML = warningHtml;
            warningsContainer.appendChild(warningElement);
            warningsContainer.style.display = 'block';
        }
        if (warningsContainer.children.length === 0) warningsContainer.style.display = 'none';
    }

    function handleCostSelection(row, itemData) {
        const modal = document.getElementById('cost-choice-modal');
        const costOptionsContainer = document.getElementById('cost-options');
        const availableCosts = [];
        if (itemData.cost > 0) availableCosts.push({ value: itemData.cost });
        if (itemData.cost_2 > 0) availableCosts.push({ value: itemData.cost_2 });
        if (itemData.cost_3 > 0) availableCosts.push({ value: itemData.cost_3 });
        if (availableCosts.length > 1) {
            costOptionsContainer.innerHTML = '';
            document.getElementById('cost-modal-title').textContent = `Choose Price for ${itemData.item_code}`;
            availableCosts.forEach(cost => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'cost-option-btn';
                button.textContent = `${currencySymbol} ${parseFloat(cost.value).toFixed(2)}`;
                button.dataset.cost = cost.value;
                button.addEventListener('click', () => {
                    const targetRow = modal.currentTargetRow;
                    if(targetRow) {
                        const unitPriceInput = targetRow.querySelector('[name$="[unit_price]"]');
                        unitPriceInput.value = cost.value;
                        calculateRowTotal(targetRow);
                    }
                    modal.style.display = 'none';
                });
                costOptionsContainer.appendChild(button);
            });
            modal.currentTargetRow = row;
            modal.style.display = 'flex';
            setTimeout(() => costOptionsContainer.querySelector('.cost-option-btn')?.focus(), 100);
        }
    }

    // --- Keyboard Navigation & Modal Listeners ---
    document.addEventListener('keydown', function (event) {
        const activeElement = event.target;
        
        // Modal Shortcuts
        const isPlusKey = (event.key === '+' || (event.shiftKey && event.key === '=')) && !event.repeat;
        if (isPlusKey && !activeElement.closest('.modal-overlay')) {
            event.preventDefault();
            const modal = document.getElementById('invoice-summary-modal');
            if (modal && modal.style.display !== 'flex') {
                modal.style.display = 'flex';
                calculateSummaryFields();
                setTimeout(() => document.querySelector('input[name="summary_discount"]')?.focus(), 100);
            }
        }
        if (event.key === "Escape" && activeElement.closest('.modal-overlay')) {
            activeElement.closest('.modal-overlay').style.display = 'none';
        }

        // Search Results Navigation
        if (activeElement.classList.contains('item-search') || activeElement.classList.contains('cust-item-search')) {
            const resultsContainer = activeElement.closest('.input-group')?.querySelector('.search-results');
            const items = resultsContainer?.querySelectorAll('.result-item');
            if (items && items.length > 0) {
                let currentIndex = Array.from(items).findIndex(item => item.classList.contains('active'));
                if (event.key === 'ArrowDown') {
                    event.preventDefault();
                    if (currentIndex >= 0) items[currentIndex].classList.remove('active');
                    currentIndex = (currentIndex + 1) % items.length;
                    items[currentIndex].classList.add('active');
                } else if (event.key === 'ArrowUp') {
                    event.preventDefault();
                    if (currentIndex >= 0) items[currentIndex].classList.remove('active');
                    currentIndex = (currentIndex - 1 + items.length) % items.length;
                    items[currentIndex].classList.add('active');
                } else if (event.key === 'Enter') {
                    const activeItem = items[currentIndex];
                    if (activeItem) {
                        event.preventDefault();
                        activeItem.click();
                        moveToNextField(activeElement);
                    }
                }
            }
        }

        // Item Row Navigation
        if (event.key === 'Enter' && activeElement.closest('.item-row')) {
            event.preventDefault();
            moveToNextField(activeElement);
        }
    });

    // function moveToNextField(currentElement) {
    //     const row = currentElement.closest('.item-row');
    //     const fieldSelectors = ['.item-search', '.qty', '[name$="[unit_price]"]', '[name$="[tax]"]', '.discount'];
    //     const inputsInRow = fieldSelectors.map(selector => row.querySelector(selector)).filter(el => el);
    //     const currentIndex = inputsInRow.indexOf(currentElement);

    //     if (currentIndex !== -1 && currentIndex < inputsInRow.length - 1) {
    //         inputsInRow[currentIndex + 1].focus();
    //     } else {
    //         const addItemButton = document.getElementById('add-item');
    //         if (addItemButton) {
    //             addItemButton.click();
    //         }
    //     }
    // }

    // ✅✅✅ FIX #2: Make the moveToNextField function more robust ✅✅✅
    function moveToNextField(currentElement) {
        // Check if we are in an item row first
        const row = currentElement.closest('.item-row');
        if (row) {
            const fieldSelectors = ['.item-search', '.qty', '[name$="[unit_price]"]', '[name$="[tax]"]', '.discount'];
            const inputsInRow = fieldSelectors.map(selector => row.querySelector(selector)).filter(el => el);
            const currentIndex = inputsInRow.indexOf(currentElement);

            if (currentIndex !== -1 && currentIndex < inputsInRow.length - 1) {
                inputsInRow[currentIndex + 1].focus();
            } else {
                const addItemButton = document.getElementById('add-item');
                if (addItemButton) {
                    addItemButton.click();
                }
            }
            return; // Exit the function after handling the item row
        }

        // If not in an item row, check if it's the supplier input
        if (currentElement.closest('.customer-name-wrapper')) {
            // After selecting a supplier, just move focus to the next logical field, like purchase date
            document.querySelector('input[name="purchase_date"]')?.focus();
        }
    }


    // --- Other Listeners ---
    const bankToggle = document.getElementById('pay-via-bank-toggle');
    const bankDetails = document.getElementById('bank-payment-details');
    if (bankToggle && bankDetails) {
        bankToggle.addEventListener('change', function() {
            bankDetails.style.display = this.checked ? 'block' : 'none';
        });
    }

    // --- Final call on page load ---
    updateLiveTotal();
});
</script>
@endpush