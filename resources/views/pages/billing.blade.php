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
        <?php /* <h2>{{ isset($draft) ? 'Edit Invoice' : 'Generate Invoice' }}</h2> */ ?>
        <h2>
            @if(isset($draft) && $draft instanceof \App\Models\Invoice)
                Edit Invoice
            @elseif(isset($draft))
                Edit Draft
            @else
                Generate Invoice
            @endif
        </h2>
        <button class="btn dark" id="billing-history">History</button>
    </div>

    {{-- ✅ START: DYNAMIC FORM ACTION & METHOD --}}
    @php
        $formAction = route('invoices.store'); // Default for new invoices
        if (isset($draft)) {
            if ($draft instanceof \App\Models\Invoice) {
                $formAction = route('invoices.update', $draft->id);
            } elseif ($draft instanceof \App\Models\DraftInvoice) {
                // This route name is from your original code for updating drafts
                $formAction = route('invoices-drafts.update', $draft->id);
            }
        }
    @endphp
    
    <?php /* <form action="{{ isset($draft) ? route('invoices-drafts.update', $draft->id) : route('invoices.store') }}" method="POST" id="invoiceForm">
        @csrf
        @if(isset($draft))
            @method('POST')
            <input type="hidden" name="invoice_id" value="{{ $draft->id }}">
        @endif
        */ ?>
    
    <form action="{{ $formAction }}" method="POST" id="invoiceForm">
        @csrf
        @if(isset($draft) && $draft instanceof \App\Models\Invoice)
            @method('PUT')
        @elseif(isset($draft) && $draft instanceof \App\Models\DraftInvoice)
            @method('POST')
            <input type="hidden" name="invoice_id" value="{{ $draft->id }}">
        @endif
    {{-- ✅ END: DYNAMIC FORM ACTION & METHOD --}}
        
        <div class="form-card">
            <div class="invoice-section">
                <div class="left-container">
                    <div class="row">
                        <div class="col">
                            <label>Customer Name</label>
                            <div class="input-group customer-name-wrapper">
                                <input type="hidden" name="customer_id" id="customer_id" value="{{ old('customer_id', $draft->customer_id ?? $defaultCustomer->id ?? '') }}">
                                <input type="text" name="customer_name" placeholder="Search..." autocomplete="off"
                                    value="{{ old('customer_name', $draft->customer->name ?? $defaultCustomer->name ?? '') }}" class="cust-item-search">
                                <div class="search-results" id="customer-results"></div>
                                <a href="{{ route('customer.add', ['mode' => 'add']) }}" class="add-icon" title="Add New Customer">
                                    <i class="bi bi-plus-circle-fill"></i>
                                </a>
                            </div>
                        </div> 
                        <div class="col">
                            <label>Billing Date</label>
                            <input type="date" name="billing_date" value="{{ old('billing_date', $draft->billing_date ?? now()->toDateString()) }}">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col">
                            <label>Customer Phone</label>
                            <input type="text" name="customer_phone" id="customer_phone" value="{{ old('customer_phone', $draft->customer->phone ?? $defaultCustomer->phone ?? '') }}" placeholder="Phone">
                        </div>
                        <div class="col">
                            <label>Due Date</label>
                            <input type="date" name="due_date" id="due_date" value="{{ old('due_date', $draft->due_date ?? now()->toDateString()) }}">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col full-width">
                            <label>Preparer Name</label>
                            <input type="text" name="prepared_by" value="{{ old('prepared_by', $draft->prepared_by ?? Auth::user()->name ?? 'Admin') }}" placeholder="Prepared by">
                        </div>
                    </div>
                </div>

                <div class="right-container">
                    <div class="total-box">
                        <label>Total Invoice Amount</label>
                        <div class="total-amount" id="live-total">0.00 {{ $currencySymbol }}</div>
                    </div>
                </div>
            </div>

            {{-- ✅ START: ADD THIS NEW WHOLESALE TOGGLE BLOCK --}}
            
            {{-- ✅ MODIFIED: Wholesale toggle with permission check --}}
            <div class="sale-mode-container">
                <label for="wholesale-mode-toggle" 
                       class="{{ auth()->user()->hasPermission('wholesale') ? '' : 'disabled-label' }}"
                       title="{{ auth()->user()->hasPermission('wholesale') ? '' : 'This feature is not included in your current plan.' }}">
                    Switch to Wholesale
                </label>
                <label class="toggle-switch">
                    <input type="checkbox" id="wholesale-mode-toggle" 
                           {{ auth()->user()->hasPermission('wholesale') ? '' : 'disabled' }}>
                    <span class="slider"></span>
                </label>
            </div>

            {{-- ✅ END: ADD THIS NEW WHOLESALE TOGGLE BLOCK --}}
            
            {{-- Items Header --}}
            <div class="row-old row-header">
                <div>Item Code</div><div>Quantity</div><div>Unit Price</div><div>Tax</div><div>Discount</div><div>Total</div><div></div>
            </div>

            {{-- Items List --}}
            
            {{-- ✅ MODIFIED: This container is now ONLY for the active, new item row --}}
            <div id="item-container">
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
                             <input type="text" placeholder="Discount ({{ $currencySymbol }})" class="discount" value="0" data-discount-mode="price">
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


            <?php /* <button type="button" id="add-item" class="btn success add-btn"><i class="bi bi-plus-circle"></i> Add Item</button> */ ?>

            <div class="form-actions-bar" style="margin-top: 15px;">
                <button type="button" id="add-item" class="btn success add-btn"><i class="bi bi-plus-circle"></i> Add Item</button>
            </div>
            
            
         {{--</div>--}}

         {{-- ✅ NEW: This container is for previously added items --}}
            <div id="added-items-container">
                @if(isset($draft) && $draft->items->count())
                    @foreach($draft->items as $idx => $item)
                        <div class="row-old item-row">
                            <input type="hidden" name="items[{{ $idx }}][item_code]" class="item-id" value="{{ $item->inventory->id ?? $item->item_code }}">
                            <div class="input-group">
                                {{--<input type="text" name="items[{{ $idx }}][name]" class="item-search" value="{{ $item->inventory->item_code ?? '' }}" autocomplete="off" readonly style="border: none; background-color: transparent;">--}}
                                <input type="text" name="items[{{ $idx }}][name]" class="item-search" value="{{ isset($item->inventory) ? $item->inventory->item_code . ' - ' . $item->inventory->name : '' }}" autocomplete="off" readonly style="border: none; background-color: transparent;">
                                <div class="search-results item-results"></div>
                            </div>
                            <input type="number" name="items[{{ $idx }}][quantity]" class="qty" value="{{ $item->quantity }}" min="1" readonly>
                            <input type="text" name="items[{{ $idx }}][unit_price]" value="{{ number_format($item->unit_price,2, '.', '') }}" readonly>
                            <input type="text" name="items[{{ $idx }}][tax]" value="{{ $item->tax }}" readonly>
                            <div class="discount-wrapper">
                                <input type="text" placeholder="Discount ({{ $currencySymbol }})" class="discount" value="{{ number_format($item->discount, 2, '.', '') }}" data-discount-mode="price" readonly>
                                <input type="hidden" name="items[{{ $idx }}][discount]" class="final-discount-value" value="{{ number_format($item->discount, 2, '.', '') }}">
                                <i class="bi bi-percent discount-mode-toggle" title="Switch to Percentage Discount" style="display: none;"></i>
                            </div>
                            <div class="total-with-remove">
                                <input type="text" name="items[{{ $idx }}][total]" value="{{ number_format($item->total, 2, '.', '')  }}" readonly>
                                {{-- ✅ NEW: Added the edit button, visible by default for draft items --}}
                                <button type="button" class="btn info edit-row" title="Edit Item" style="display: inline-block;"><i class="bi bi-pencil-fill"></i></button>

                                <button type="button" class="btn danger remove-row"><i class="bi bi-x-lg"></i></button>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>

        <button type="button" id="open-summary-modal" class="btn success add-btn" style="display: none;" >
                <i class="bi bi-plus-circle"></i> 
        </button>
        

        <!-- Modal -->
        <div id="invoice-summary-modal" class="modal-overlay">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>Bill</h3>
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
                        <label>Invoice Subtotal</label>
                        <input type="text" name="summary_subtotal" readonly>
                    </div>
                    <div class="modal-row">
                        <label>Cash</label>
                        <input type="number" name="summary_cash" placeholder="0">
                    </div>
                    <div class="modal-row">
                        <label>Invoice Balance</label>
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
                        <?php /*
                        <button type="submit" name="action" value="generate" class="btn primary">
                            {{ isset($draft) ? 'Generate to Invoice' : 'Generate Invoice' }}
                        </button>
                        <button type="submit" name="action" value="draft" class="btn secondary">
                            {{ isset($draft) ? 'Update Draft' : 'Save Draft' }}
                        </button>
                        */ ?>
                        {{-- ✅ START: DYNAMIC BUTTONS --}}
                            <button type="submit" name="action" value="generate" class="btn primary">
                                @if(isset($draft) && $draft instanceof \App\Models\Invoice)
                                    Update Invoice
                                @elseif(isset($draft))
                                    Generate to Invoice
                                @else
                                    Generate Invoice
                                @endif
                            </button>

                            {{-- Only show draft button if not editing a finalized invoice --}}
                            @if(!isset($draft) || !($draft instanceof \App\Models\Invoice))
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

{{-- ✅ START: ADD THIS NEW CONFIRMATION MODAL HTML --}}
<div id="wholesale-confirm-modal" class="confirmation-modal-overlay" style="display: none;">
    <div class="confirmation-modal-content">
        <h3>Confirm Wholesale Switch</h3>
        <p id="wholesale-confirm-message">Are you sure you want to switch to Wholesale mode? This will refresh the page and clear any unsaved items.</p>
        <div class="confirmation-modal-actions">
            <button id="confirm-wholesale-no" class="btn secondary">No, Cancel</button>
            <button id="confirm-wholesale-yes" class="btn primary">Yes, Switch</button>
        </div>
    </div>
</div>
{{-- ✅ END: ADD THIS NEW CONFIRMATION MODAL HTML --}}

{{-- ADD THIS: Price Selection Modal --}}
<div id="price-choice-modal" class="modal-overlay" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="price-modal-title">Choose a Price</h3>
            <button type="button" class="close-modal" id="close-price-modal">&times;</button>
        </div>
        <div class="modal-body" id="price-options">
            {{-- Price buttons will be dynamically inserted here by JavaScript --}}
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    // --- Setup itemIndex for new rows ---
let itemIndex = {{ isset($draft) ? $draft->items->count() : 1 }};

//currency-change
// Get from blade
const currencyRate = parseFloat("{{ $currencyRate }}");
const currencySymbol = "{{ $currencySymbol }}";
const currencyCode = "{{ $currencyCode }}";
const baseCurrency = "{{ $baseCurrency }}";



// ✅ REPLACEMENT for the 'add-item' click listener
// document.getElementById('add-item').addEventListener('click', () => {
//     const activeContainer = document.getElementById('item-container');
//     const addedContainer = document.getElementById('added-items-container');
    
//     const currentRow = activeContainer.querySelector('.item-row');
    
//     const currentItemInput = currentRow.querySelector('.item-id');
//     if (!currentItemInput || !currentItemInput.value) {
//         alert('Please select an item before adding a new one.');
//         currentRow.querySelector('.item-search').focus();
//         return;
//     }
    
//     currentRow.querySelectorAll('input:not([type=hidden]), select').forEach(input => {
//         input.readOnly = true;
//     });
//     const searchInput = currentRow.querySelector('.item-search');
//     if (searchInput) {
//         searchInput.style.border = 'none';
//         searchInput.style.backgroundColor = 'transparent';
//     }
//     const discountToggle = currentRow.querySelector('.discount-mode-toggle');
//     if (discountToggle) {
//         discountToggle.style.display = 'none';
//     }
//     addedContainer.prepend(currentRow);

//     const newRow = document.createElement('div');
//     newRow.className = 'row-old item-row';
//     newRow.innerHTML = `
//         <input type="hidden" name="items[${itemIndex}][item_code]" class="item-id">
//         <div class="input-group">
//             <input type="text" name="items[${itemIndex}][name]" class="item-search" placeholder="Search..." autocomplete="off">
//             <div class="search-results item-results"></div>
//         </div>
//         <input type="number" name="items[${itemIndex}][quantity]" class="qty" value="1" min="1">
//         <input type="text" name="items[${itemIndex}][unit_price]" placeholder="Unit Price (${currencySymbol})">
//         <input type="text" name="items[${itemIndex}][tax]" placeholder="Tax (%)">
//         <div class="discount-wrapper">
//             <input type="text" placeholder="Discount (${currencySymbol})" class="discount" value="0" data-discount-mode="price">
//             <input type="hidden" name="items[${itemIndex}][discount]" class="final-discount-value" value="0">
//             <i class="bi bi-percent discount-mode-toggle" title="Switch to Percentage Discount"></i>
//         </div>
//         <div class="total-with-remove">
//             <input type="text" name="items[${itemIndex}][total]" placeholder="Total" readonly>
//             <button class="btn danger remove-row"><i class="bi bi-x-lg"></i></button>
//         </div>`;
        
//     activeContainer.innerHTML = '';
//     activeContainer.appendChild(newRow);
//     newRow.querySelector('.item-search').focus();
//     itemIndex++;
//     calculateSummaryFields();
// });

// ✅ MODIFIED: The 'add-item' click listener to support the edit feature
document.getElementById('add-item').addEventListener('click', () => {
    const activeContainer = document.getElementById('item-container');
    const addedContainer = document.getElementById('added-items-container');
    
    const currentRow = activeContainer.querySelector('.item-row');
    
    // Validation: Ensure an item is selected before adding a new row
    const currentItemInput = currentRow.querySelector('.item-id');
    if (!currentItemInput || !currentItemInput.value) {
        alert('Please select an item before adding a new one.');
        currentRow.querySelector('.item-search').focus();
        return;
    }
    
    // Make the current row read-only
    currentRow.querySelectorAll('input:not([type=hidden]), select').forEach(input => {
        input.readOnly = true;
    });
    const searchInput = currentRow.querySelector('.item-search');
    if (searchInput) {
        searchInput.style.border = 'none';
        searchInput.style.backgroundColor = 'transparent';
    }
    const discountToggle = currentRow.querySelector('.discount-mode-toggle');
    if (discountToggle) {
        discountToggle.style.display = 'none';
    }

    // ✅ NEW: Show the edit icon on the row being added
    const editBtn = currentRow.querySelector('.edit-row');
    if (editBtn) {
        editBtn.style.display = 'inline-block';
    }

    // Move the completed row to the 'added items' list
    addedContainer.prepend(currentRow);

    // Create the new active row for the next item
    const newRow = document.createElement('div');
    newRow.className = 'row-old item-row';
    // ✅ MODIFIED: The new row template now includes the hidden edit button
    newRow.innerHTML = `
        <input type="hidden" name="items[${itemIndex}][item_code]" class="item-id">
        <div class="input-group">
            <input type="text" name="items[${itemIndex}][name]" class="item-search" placeholder="Search..." autocomplete="off">
            <div class="search-results item-results"></div>
        </div>
        <input type="number" name="items[${itemIndex}][quantity]" class="qty" value="1" min="1">
        <input type="text" name="items[${itemIndex}][unit_price]" placeholder="Unit Price (${currencySymbol})">
        <input type="text" name="items[${itemIndex}][tax]" placeholder="Tax (%)">
        <div class="discount-wrapper">
            <input type="text" placeholder="Discount (${currencySymbol})" class="discount" value="0" data-discount-mode="price">
            <input type="hidden" name="items[${itemIndex}][discount]" class="final-discount-value" value="0">
            <i class="bi bi-percent discount-mode-toggle" title="Switch to Percentage Discount"></i>
        </div>
        <div class="total-with-remove">
            <input type="text" name="items[${itemIndex}][total]" placeholder="Total" readonly>
            <button type="button" class="btn info edit-row" title="Edit Item"><i class="bi bi-pencil-fill"></i></button>
            <button type="button" class="btn danger remove-row"><i class="bi bi-x-lg"></i></button>
        </div>`;
        
    activeContainer.innerHTML = '';
    activeContainer.appendChild(newRow);
    newRow.querySelector('.item-search').focus();
    itemIndex++;
    calculateSummaryFields();
});


// ✅ NEW: Edit Item Row Logic (using Event Delegation)
document.getElementById('added-items-container').addEventListener('click', function(e) {
    const editBtn = e.target.closest('.edit-row');
    if (!editBtn) return; // Exit if the click wasn't on an edit button

    const rowToEdit = editBtn.closest('.item-row');
    const activeContainer = document.getElementById('item-container');
    const currentActiveRow = activeContainer.querySelector('.item-row');

    if (!rowToEdit) return; // Safety check

    // 1. Remove the current (and likely empty) active row
    if (currentActiveRow) {
        currentActiveRow.remove();
    }

    // 2. Make all input fields in the selected row editable again
    rowToEdit.querySelectorAll('input:not([type=hidden]), select').forEach(input => {
        input.readOnly = false;
    });

    // 3. Restore the original styles and visibility of interactive elements
    const searchInput = rowToEdit.querySelector('.item-search');
    if (searchInput) {
        searchInput.style.border = ''; // Reverts to stylesheet's default
        searchInput.style.backgroundColor = ''; // Reverts to stylesheet's default
    }
    const discountToggle = rowToEdit.querySelector('.discount-mode-toggle');
    if (discountToggle) {
        discountToggle.style.display = 'inline-block';
    }

    // 4. Hide the edit button again, as the row is now active for editing
    editBtn.style.display = 'none';

    // 5. Move the now-editable row from the "added" list to the "active" container
    activeContainer.appendChild(rowToEdit);
    
    // 6. Set focus on the search input for a better user experience
    searchInput.focus();

    // 7. Recalculate totals
    calculateSummaryFields();
});

// Remove row

document.addEventListener('click', e => {
    const btn = e.target.closest('.remove-row');
    if (btn && e.pointerType !== '' && e.pointerType !== 'keyboard') {
        e.preventDefault();
        btn.closest('.item-row').remove();
        calculateSummaryFields();
    }
});

/**
 * ✅ NEW: Toggles the discount mode between 'price' and 'percentage' for a given row.
 * @param {HTMLElement} icon - The icon element that was clicked.
 */
function toggleDiscountMode(icon) {
    const wrapper = icon.closest('.discount-wrapper');
    const input = wrapper.querySelector('.discount');
    const currentMode = input.dataset.discountMode;

    if (currentMode === 'price') {
        // Switch to Percentage mode
        input.dataset.discountMode = 'percentage';
        input.placeholder = 'Discount (%)';
        icon.classList.remove('bi-percent');
        icon.classList.add('bi-cash-coin'); // Bootstrap icon for currency
        icon.title = 'Switch to Price Discount';
    } else {
        // Switch back to Price mode
        input.dataset.discountMode = 'price';
        input.placeholder = `Discount (${currencySymbol})`;
        icon.classList.remove('bi-cash-coin');
        icon.classList.add('bi-percent');
        icon.title = 'Switch to Percentage Discount';
    }

    // Trigger recalculation after switching mode
    const row = wrapper.closest('.item-row');
    calculateRowTotal(row);
}

// Add a single, delegated event listener for the toggle icons
document.getElementById('item-container').addEventListener('click', function(e) {
    if (e.target.classList.contains('discount-mode-toggle')) {
        toggleDiscountMode(e.target);
    }
});


/**
 * ✅ REPLACED: The new, smarter calculation function.
 */
function calculateRowTotal(row) {
    const qtyInput = row.querySelector('.qty');
    const priceInput = row.querySelector('[name$="[unit_price]"]');
    const taxInput = row.querySelector('[name$="[tax]"]');
    const discountInput = row.querySelector('.discount');
    const totalInput = row.querySelector('[name$="[total]"]');
    
    // Hidden input for the final discount value sent to the backend.
    // We will create it if it doesn't exist.
    let finalDiscountInput = row.querySelector('.final-discount-value');
    if (!finalDiscountInput) {
        finalDiscountInput = document.createElement('input');
        finalDiscountInput.type = 'hidden';
        finalDiscountInput.className = 'final-discount-value';
        // The name must match what the backend expects for the discount value
        finalDiscountInput.name = discountInput.name; 
        row.appendChild(finalDiscountInput);
        
        // Make the visible input have a different name so it's not submitted
        discountInput.name = ''; 
    }

    const qty = parseFloat(qtyInput.value) || 0;
    const price = parseFloat(priceInput.value) || 0;
    const taxPct = parseFloat(taxInput.value) || 0;
    const discountValue = parseFloat(discountInput.value) || 0;
    const discountMode = discountInput.dataset.discountMode || 'price';

    const itemSubtotal = qty * price;
    let totalDiscountAmount = 0;

    // --- Core Discount Logic ---
    if (discountMode === 'price') {
        // BUG FIX: Discount is per item, so multiply by quantity.
        totalDiscountAmount = discountValue * qty;
    } else { // mode is 'percentage'
        // NEW FEATURE: Calculate percentage discount from the item's subtotal.
        totalDiscountAmount = itemSubtotal * (discountValue / 100);
    }
    
    // Update the hidden input with the final calculated total discount for the row.
    // The backend will receive this value.
    finalDiscountInput.value = totalDiscountAmount.toFixed(2);

    // --- Final Total Calculation ---
    const taxableAmount = itemSubtotal; // Tax is often calculated on the pre-discount amount
    const taxAmount = taxableAmount * (taxPct / 100);
    const finalTotal = (itemSubtotal + taxAmount) - totalDiscountAmount;

    totalInput.value = finalTotal.toFixed(2);
    
    // This function remains unchanged and is called at the end.
    calculateSummaryFields();
}


// ROBUST CUSTOMER live-search (Using Event Delegation)
    document.addEventListener('input', function(e) {
        if (e.target.name !== 'customer_name') return;
        const input = e.target;
        const q = input.value.trim();
        const results = document.getElementById('customer-results');
        if (q.length < 2) {
            results.innerHTML = '';
            return;
        }
        fetch(`/search/customers?q=${encodeURIComponent(q)}`)
            .then(res => res.json())
            .then(arr => {
                results.innerHTML = '';
                arr.forEach(c => {
                    const d = document.createElement('div');
                    d.className = 'result-item';
                    d.innerText = c.name;
                    d.dataset.phone = c.phone;
                    d.dataset.id = c.id;
                    d.addEventListener('click', () => {
                        document.querySelector('input[name="customer_name"]').value = c.name;
                        document.querySelector('input[name="customer_phone"]').value = c.phone;
                        document.getElementById('customer_id').value = c.id;
                        results.innerHTML = '';
                    });
                    results.appendChild(d);
                });
            });
    });


// --- ITEM live-search ---
// document.addEventListener('input', e => {
//     if (!e.target.classList.contains('item-search')) return;

//     const q = e.target.value.trim();
//     const box = e.target.closest('.input-group').querySelector('.item-results');

//     if (q.length < 2) {
//         box.innerHTML = '';
//         return;
//     }

//     // ✅ START: NEW LOGIC TO DETERMINE SALE MODE
//     // 1. Find our new toggle switch.
//     const wholesaleToggle = document.getElementById('wholesale-mode-toggle');
    
//     // 2. Determine the context based on whether the toggle is checked.
//     const context = wholesaleToggle.checked ? 'wholesale' : 'retail';
//     // ✅ END: NEW LOGIC

//     // ✅ MODIFIED: The fetch URL now dynamically includes the context.
//     fetch(`/search/items?q=${encodeURIComponent(q)}&context=${context}`)
//         .then(res => res.json())
//         .then(arr => {
//             box.innerHTML = '';
//             arr.forEach(i => {
//                 const d = document.createElement('div');
//                 d.className = 'result-item';
                
//                 let stockClass = 'text-success';
//                 if (i.stock_quantity <= 20) stockClass = 'text-warning';
//                 if (i.stock_quantity <= 0) stockClass = 'text-danger';

//                 d.innerHTML = `
//                     <div class="item-info">
//                         <strong>${i.item_code}</strong> - ${i.name}
//                     </div>
//                     <div class="item-stock ${stockClass}">
//                         Stock: ${i.stock_quantity}
//                     </div>
//                 `;

//                 // The backend now sends the correct price (retail or wholesale)
//                 // in the 'unit_price' key, so the rest of the logic works perfectly.
//                 d.dataset.id = i.id;
//                 d.dataset.price = i.unit_price;
//                 d.dataset.tax = i.tax;
//                 d.dataset.itemCode = i.item_code;
//                 d.dataset.itemName = i.name; 
//                 // --- NEW DATA ---
//                 d.dataset.cost = i.cost;
//                 d.dataset.retailPrice = i.retail_price;
//                 d.dataset.wholesalePrice = i.wholesale_price;

//                 d.addEventListener('click', () => {
//                     const row = e.target.closest('.item-row');
//                     // Store pricing data directly on the row for later access
//                         row.dataset.itemId = d.dataset.id;
//                         row.dataset.itemCode = d.dataset.itemCode;
//                         row.dataset.cost = d.dataset.cost;
//                         row.dataset.retailPrice = d.dataset.retailPrice;
//                         row.dataset.wholesalePrice = d.dataset.wholesalePrice;

//                     row.querySelector('.item-id').value = d.dataset.id;
//                     // e.target.value = d.dataset.itemCode;
//                     // ✅ CHANGE THIS LINE to display both code and name
//                     e.target.value = `${d.dataset.itemCode} - ${d.dataset.itemName}`;
//                     row.querySelector('[name$="[unit_price]"]').value = d.dataset.price;
//                     row.querySelector('[name$="[tax]"]').value = d.dataset.tax;

//                     // Trigger the check immediately upon selection
//                         checkBillingPriceWarning(row);

//                     calculateRowTotal(row);
//                     box.innerHTML = '';
//                 });
//                 box.appendChild(d);
//             });
//         });
// });

document.addEventListener('input', e => {
    if (!e.target.classList.contains('item-search')) return;

    const q = e.target.value.trim();
    const box = e.target.closest('.input-group').querySelector('.item-results');

    if (q.length < 2) {
        box.innerHTML = '';
        return;
    }

    const wholesaleToggle = document.getElementById('wholesale-mode-toggle');
    const context = wholesaleToggle.checked ? 'wholesale' : 'retail';

    fetch(`/search/items?q=${encodeURIComponent(q)}&context=${context}`)
        .then(res => res.json())
        .then(arr => {
            box.innerHTML = '';
            arr.forEach(i => {
                const d = document.createElement('div');
                d.className = 'result-item';
                
                let stockClass = i.stock_quantity > 20 ? 'text-success' : (i.stock_quantity > 0 ? 'text-warning' : 'text-danger');

                d.innerHTML = `
                    <div class="item-info">
                        <strong>${i.item_code}</strong> - ${i.name}
                    </div>
                    <div class="item-stock ${stockClass}">
                        Stock: ${i.stock_quantity}
                    </div>
                `;

                // ✅ CHANGED: Store the entire item data object for later use.
                // This makes passing all prices to our new function much cleaner.
                d.itemData = i;

                d.addEventListener('click', () => {
                    const row = e.target.closest('.item-row');
                    const itemData = d.itemData; // Get the full item object

                    // Fill row with default data (existing workflow)
                    row.querySelector('.item-id').value = itemData.id;
                    e.target.value = `${itemData.item_code} - ${itemData.name}`;
                    row.querySelector('[name$="[unit_price]"]').value = itemData.unit_price;
                    row.querySelector('[name$="[tax]"]').value = itemData.tax;

                    // Store cost/price data on the row for the warning system
                    row.dataset.itemId = itemData.id;
                    row.dataset.itemCode = itemData.item_code;
                    row.dataset.cost = itemData.cost;
                    row.dataset.wholesalePrice = itemData.wholesale_price;

                    // Trigger existing calculations and checks
                    checkBillingPriceWarning(row);
                    calculateRowTotal(row);
                    box.innerHTML = '';

                    // ✅ NEW: After filling defaults, check for multiple prices and show the modal if needed.
                    handlePriceSelection(row, itemData);
                });
                box.appendChild(d);
            });
        });
});

// ✅ NEW FUNCTION: Handles the logic for showing the price selection modal.
function handlePriceSelection(row, itemData) {
    const modal = document.getElementById('price-choice-modal');
    const priceOptionsContainer = document.getElementById('price-options');
    const wholesaleToggle = document.getElementById('wholesale-mode-toggle');

    const isWholesale = wholesaleToggle.checked;
    const availablePrices = [];
    const modeLabel = isWholesale ? 'Wholesale' : 'Retail';

    // Collect all valid prices for the current mode
    if (isWholesale) {
        if (itemData.wholesale_price > 0) availablePrices.push({ value: itemData.wholesale_price });
        if (itemData.wholesale_price_2 > 0) availablePrices.push({ value: itemData.wholesale_price_2 });
        if (itemData.wholesale_price_3 > 0) availablePrices.push({ value: itemData.wholesale_price_3 });
    } else {
        if (itemData.retail_price > 0) availablePrices.push({ value: itemData.retail_price });
        if (itemData.retail_price_2 > 0) availablePrices.push({ value: itemData.retail_price_2 });
        if (itemData.retail_price_3 > 0) availablePrices.push({  value: itemData.retail_price_3 });
    }

    // Only show the modal if there is more than one price option
    if (availablePrices.length > 1) {
        priceOptionsContainer.innerHTML = ''; // Clear previous options
        document.getElementById('price-modal-title').textContent = `Choose Price for ${itemData.item_code}`;

        availablePrices.forEach(price => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'price-option-btn';
            // Format the price value according to your currency settings
            const formattedPrice = (parseFloat(price.value) * currencyRate).toFixed(2);
            // button.textContent = `${price.label}: ${currencySymbol} ${formattedPrice}`;
            button.textContent = `${currencySymbol} ${formattedPrice}`;
            button.dataset.price = price.value; // Store the original, unformatted price
            priceOptionsContainer.appendChild(button);
        });

        // Store a reference to the current row on the modal itself
        modal.currentTargetRow = row;
        modal.style.display = 'flex';
        // Focus the first button in the modal for keyboard accessibility
        setTimeout(() => priceOptionsContainer.querySelector('.price-option-btn')?.focus(), 100);
    }
}

// =========================================================================
    // ✅ 2. THE PRICE WARNING FUNCTION
    // =========================================================================
    function checkBillingPriceWarning(itemRow) {
        const warningsContainer = document.getElementById('price-warnings-container');
        if (!warningsContainer) return; // Exit if container doesn't exist

        const itemId = itemRow.dataset.itemId;

        // First, remove any existing warning for this specific item
        const existingWarning = warningsContainer.querySelector(`[data-warning-for="${itemId}"]`);
        if (existingWarning) {
            existingWarning.remove();
        }

        // Retrieve price data. Use 0 as a fallback if data is not present.
        const costPrice = parseFloat(itemRow.dataset.cost || 0);
        const wholesalePrice = parseFloat(itemRow.dataset.wholesalePrice || 0);
        const currentPriceInput = itemRow.querySelector('[name$="[unit_price]"]');
        const currentSellingPrice = parseFloat(currentPriceInput.value);

        if (isNaN(currentSellingPrice)) {
            if (warningsContainer.children.length === 0) warningsContainer.style.display = 'none';
            return;
        }

        let warnings = [];
        if (costPrice > 0 && currentSellingPrice < costPrice) {
            // warnings.push(`Selling below Cost Price (${costPrice.toFixed(2)}).`);
            warnings.push(`Selling below Cost Price `);
        }
        if (wholesalePrice > 0 && currentSellingPrice < wholesalePrice) {
            // warnings.push(`Selling below Wholesale Price (${wholesalePrice.toFixed(2)}).`);
            warnings.push(`Selling below Wholesale Price `);
        }

        if (warnings.length > 0) {
            let editUrl = "{{ url('inventories') }}/" + itemId + "/edit";
            let warningHtml = `For item <strong>${itemRow.dataset.itemCode}</strong>: ${warnings.join(' ')} <a href="${editUrl}" target="_blank">Edit Item</a>`;

            const warningElement = document.createElement('div');
            warningElement.className = 'price-warning-item';
            warningElement.dataset.warningFor = itemId;
            warningElement.innerHTML = warningHtml;

            warningsContainer.appendChild(warningElement);
            warningsContainer.style.display = 'block';
        }

        if (warningsContainer.children.length === 0) {
            warningsContainer.style.display = 'none';
        }
    }

    // =========================================================================
    // ✅ 3. TRIGGER THE CHECK ON PRICE CHANGE
    // =========================================================================
    document.addEventListener('input', e => {
        if (e.target.matches('.item-row [name$="[unit_price]"]')) {
            const row = e.target.closest('.item-row');
            if (row.dataset.itemId) { // Only check if an item has been selected
                checkBillingPriceWarning(row);
            }
        }
    });

    // =========================================================================
    // ✅ 4. REMOVE WARNING WHEN ROW IS REMOVED
    // =========================================================================
    document.addEventListener('click', e => {
        const removeBtn = e.target.closest('.remove-row');
        if (removeBtn) {
            const rowToRemove = removeBtn.closest('.item-row');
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
        }
    });

// Hide dropdowns on outside click
document.addEventListener('click', e => {
    if (!e.target.closest('.input-group')) {
        document.querySelectorAll('.search-results').forEach(div => div.innerHTML = '');
    }
});
// This existing code works perfectly with the new calculateRowTotal function.
document.addEventListener('input', e => {
    if (
        e.target.matches('.item-row [name$="[quantity]"]') ||
        e.target.matches('.item-row [name$="[unit_price]"]') ||
        e.target.matches('.item-row [name$="[tax]"]') ||
        e.target.matches('.item-row .discount') // Now correctly targets the visible input
    ) {
        const row = e.target.closest('.item-row');
        calculateRowTotal(row);
        calculateSummaryFields();
    }
});

// Redirect to history
document.getElementById('billing-history').addEventListener('click', () => {
    window.location.href = "{{ route('invoices.billingHistory') }}";
});



//billing date-current
document.addEventListener('DOMContentLoaded', () => {
        const billingDateInput = document.querySelector('input[name="billing_date"]');
        if (billingDateInput && !billingDateInput.value) {
            const today = new Date();
            const formatted = today.toISOString().split('T')[0]; // YYYY-MM-DD
            billingDateInput.value = formatted;
        }
    });


    //due date - 7 days from biling date
    document.addEventListener('DOMContentLoaded', () => {
        const billingInput = document.querySelector('input[name="billing_date"]');
        const dueInput = document.getElementById('due_date');

        let dueManuallyChanged = false;

        const formatDate = (date) => date.toISOString().split('T')[0];

        // Autofill billing_date if empty
        if (!billingInput.value) {
            const today = new Date();
            billingInput.value = formatDate(today);
        }

        // Autofill due_date if empty
        if (!dueInput.value) {
            const billingDate = new Date(billingInput.value);
            const dueDate = new Date(billingDate);
            dueDate.setDate(billingDate.getDate() + 7);
            dueInput.value = formatDate(dueDate);
        }

        // Track if due date is manually edited
        dueInput.addEventListener('input', () => {
            dueManuallyChanged = true;
        });

        // Update due date when billing date changes (only if due wasn't manually edited)
        billingInput.addEventListener('change', () => {
            if (!dueManuallyChanged) {
                const billingDate = new Date(billingInput.value);
                const dueDate = new Date(billingDate);
                dueDate.setDate(billingDate.getDate() + 7);
                dueInput.value = formatDate(dueDate);
            }
        });
    });

        //preparer- autofill by user 
    document.addEventListener('DOMContentLoaded', () => {
    // Check if fields are empty (only then autofill)
    const nameField = document.querySelector('input[name="prepared_by"]');
    const phoneField = document.querySelector('input[name="preparer_phone"]');
    const emailField = document.querySelector('input[name="preparer_email"]');

    if (!nameField.value && !phoneField.value && !emailField.value) {
        fetch('/profile') // assuming your route to ProfileController@show is GET /profile
            .then(response => response.json())
            .then(data => {
                if (data.name) nameField.value = data.name;
                if (data.phone) phoneField.value = data.phone;
                if (data.email) emailField.value = data.email;
            })
            .catch(error => {
                console.error('Error fetching profile info:', error);
            });
    }
});



// Payment method selection

document.addEventListener('DOMContentLoaded', function () {
    const codBtn = document.getElementById('cod-option');
    const payLaterBtn = document.getElementById('paylater-option');
    const dueDateInput = document.getElementById('due_date');
    const customerPhoneInput = document.getElementById('customer_phone');
    const customerNameInput = document.querySelector('input[name="customer_name"]');
    const customerIdInput = document.getElementById('customer_id');
    const billingInput = document.querySelector('input[name="billing_date"]');
    const form = document.getElementById('invoiceForm');
    const initialPaymentMethodInput = document.getElementById('initial_payment_method');

    let paymentMethod = 'cod'; // fallback default

    // Utility: Set customer fields to default "Cash" values
    function setCustomerToCash(editable = false) {
        customerNameInput.value = 'Cash';
        customerPhoneInput.value = 'xxxxxxxxxx';
        customerIdInput.value = '';
        customerNameInput.readOnly = !editable;
        customerPhoneInput.readOnly = !editable;
    }

    // Initialize based on draft payment method or fallback to cod
    const initialPaymentMethod = initialPaymentMethodInput ? initialPaymentMethodInput.value : 'cod';

    if (initialPaymentMethod === 'paylater') {
        paymentMethod = 'paylater';
        payLaterBtn.classList.add('active');
        codBtn.classList.remove('active');
        dueDateInput.disabled = false;

        // Do NOT override customer name, phone, billing date, or due date here
        // because draft values are already filled by Blade

        document.getElementById('payment_method').value = 'paylater';

    } else {
        // cod mode
        paymentMethod = 'cod';
        codBtn.classList.add('active');
        payLaterBtn.classList.remove('active');
        dueDateInput.disabled = true;

        // If draft exists and customer name is not empty (means editing a draft),
        // don't override customer fields to Cash.
        // Otherwise, set to default Cash customer
        if (!customerNameInput.value || customerNameInput.value.toLowerCase() === 'cash') {
            setCustomerToCash(false);
        }
        dueDateInput.value = '0000-00-00';
        document.getElementById('payment_method').value = 'cod';
    }

    // Toggle button click handlers
    codBtn.addEventListener('click', () => {
        codBtn.classList.add('active');
        payLaterBtn.classList.remove('active');
        dueDateInput.disabled = true;
        dueDateInput.value = '0000-00-00'; // zero date
        paymentMethod = 'cod';

        setCustomerToCash(false); // readonly

        document.getElementById('payment_method').value = 'cod';
    });

    payLaterBtn.addEventListener('click', () => {
        payLaterBtn.classList.add('active');
        codBtn.classList.remove('active');
        dueDateInput.disabled = false;

        document.getElementById('payment_method').value = 'paylater';
        paymentMethod = 'paylater';

        // If switching from COD to paylater manually:
        // - make customer fields editable
        // - if current customer is "Cash", clear name and phone to empty for editing
        if (customerNameInput.value.toLowerCase() === 'cash') {
            customerNameInput.value = '';
            customerPhoneInput.value = '';
            customerIdInput.value = '';
        }
        customerNameInput.readOnly = false;
        customerPhoneInput.readOnly = false;

        // If billing date exists, set due date to 7 days after billing
        if (billingInput.value) {
            const billingDate = new Date(billingInput.value);
            const dueDate = new Date(billingDate);
            dueDate.setDate(billingDate.getDate() + 7);
            dueDateInput.value = dueDate.toISOString().split('T')[0];
        } else {
            dueDateInput.value = '';
        }
    });

    // On form submit: if cod, set due date and customer phone accordingly
    form.addEventListener('submit', () => {
        if (paymentMethod === 'cod') {
            dueDateInput.disabled = false; // enable for submission
            dueDateInput.value = '0000-00-00';
            customerPhoneInput.value = 'xxxxxxxxxx';
        }
    });
});

//model


document.getElementById('open-summary-modal').addEventListener('click', function () {
    document.getElementById('invoice-summary-modal').style.display = 'flex';
    calculateSummaryFields();
});



document.getElementById('close-summary-modal').addEventListener('click', function () {
    document.getElementById('invoice-summary-modal').style.display = 'none';
});



// ✅ REPLACEMENT for the 'calculateSummaryFields' function
function calculateSummaryFields() {
    let subtotal = 0;
    // THE FIX: Select all item rows from BOTH containers.
    document.querySelectorAll('#item-container .item-row, #added-items-container .item-row').forEach(row => {
        const totalInput = row.querySelector('[name$="[total]"]');
        if (totalInput && totalInput.value) {
            subtotal += parseFloat(totalInput.value) || 0;
        }
    });

    // The rest of the function now works correctly
    const currencyRate = parseFloat("{{ $currencyRate }}");
    let convertedTotal = subtotal * currencyRate;
    document.getElementById('modal-invoice-total').textContent = convertedTotal.toFixed(2);
    document.getElementById('live-total').textContent = convertedTotal.toFixed(2) + ' ' + currencySymbol;
    
    const discount = parseFloat(document.querySelector('[name="summary_discount"]')?.value || 0);
    const cash = parseFloat(document.querySelector('[name="summary_cash"]')?.value || 0);
    const balance = (subtotal - discount) - cash;
    document.querySelector('[name="summary_subtotal"]').value = (subtotal - discount).toFixed(2);
    document.querySelector('[name="summary_balance"]').value = balance.toFixed(2);
}


// Recalculate when discount or cash changes
document.addEventListener('input', function (e) {
    if (['summary_discount', 'summary_cash'].includes(e.target.name)) {
        calculateSummaryFields();
    }
});



document.addEventListener('keydown', function(event) {
    // Check if user pressed the "+" key and is not typing in an input field already inside the modal
    const isPlusKey = (event.key === '+' || (event.shiftKey && event.key === '=')) && !event.repeat;

    if (isPlusKey && !event.target.closest('#invoice-summary-modal')) {
        // Prevent default browser zoom or typing the "+" character
        event.preventDefault();

        // Open the modal
        const modal = document.getElementById('invoice-summary-modal');
        if (modal && modal.style.display !== 'flex') {
            modal.style.display = 'flex';
            calculateSummaryFields(); // Recalculate summary on open

            // ✅ FIX: Add the auto-focus logic here
            // We use a short timeout to ensure the element is visible before we try to focus it.
            setTimeout(() => {
                const discountInput = document.querySelector('input[name="summary_discount"]');
                if (discountInput) {
                    discountInput.focus();
                }
            }, 100); // 100ms is a safe delay
        }
    }
});

document.addEventListener('keypress', function(event) {
    if ((event.key === '+' || (event.shiftKey && event.key === '=')) && event.target.tagName === 'INPUT') {
        event.preventDefault(); // prevent + from being typed
    }
});

// Delay calculation slightly to allow all Blade-rendered data to populate
document.addEventListener('DOMContentLoaded', () => {
    setTimeout(() => {
        calculateSummaryFields();
    }, 50); // small delay to ensure values are rendered
});

//enter key funtion to navigate through item 

// Autofocus only if it's the default empty row (not draft mode)
document.addEventListener('DOMContentLoaded', () => {
    const firstRow = document.querySelector('.item-row');
    if (firstRow && firstRow.querySelector('.item-search')?.value === '') {
        firstRow.querySelector('.item-search').focus();
    }
});

document.addEventListener('keydown', function (e) {
    const input = e.target;

    // --- ITEM SEARCH: Up/Down/Enter in dropdown ---
    if (input.classList.contains('item-search') || input.classList.contains('cust-item-search')) {
        const dropdown = input.closest('.input-group')?.querySelector('.item-results');
        const items = dropdown?.querySelectorAll('.result-item');
        if (!items || items.length === 0) return;

        let currentIndex = Array.from(items).findIndex(item => item.classList.contains('active'));

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (currentIndex >= 0) items[currentIndex].classList.remove('active');
            currentIndex = (currentIndex + 1) % items.length;
            items[currentIndex].classList.add('active');
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (currentIndex >= 0) items[currentIndex].classList.remove('active');
            currentIndex = (currentIndex - 1 + items.length) % items.length;
            items[currentIndex].classList.add('active');
        } else if (e.key === 'Enter') {
            const active = items[currentIndex];
            if (active) {
                e.preventDefault();
                active.click();
                moveToNextField(input);
            }
        }
    }

    // --- Move to next field in item-row on Enter ---
    if (e.key === 'Enter' && input.closest('.item-row')) {
        e.preventDefault();
        moveToNextField(input);
    }
});

// Move to next field or row on Enter
function moveToNextField(current) {
    const row = current.closest('.item-row');
    const selectors = ['.item-search', '[name$="[quantity]"]', '[name$="[unit_price]"]', '[name$="[tax]"]', '.discount'];
    const inputs = selectors.map(sel => row.querySelector(sel)).filter(el => el);
    const index = inputs.indexOf(current);

    if (index !== -1 && index < inputs.length - 1) {
        inputs[index + 1].focus();
    } else {
        // Last field reached → Add new row
        const addBtn = document.getElementById('add-item');
        if (addBtn) addBtn.click();

        // Wait a moment and focus the new item-search
        setTimeout(() => {
            const newFirstRow = document.querySelector('.item-row');
            const newInput = newFirstRow?.querySelector('.item-search');
            if (newInput && newInput.value === '') newInput.focus();
        }, 50);
    }
}

// Hover highlight on result items
document.addEventListener('mouseover', function (e) {
    if (e.target.classList.contains('result-item')) {
        const list = e.target.parentElement;
        list.querySelectorAll('.result-item').forEach(i => i.classList.remove('active'));
        e.target.classList.add('active');
    }
});

//customer select on paylater
// Customer search keyboard navigation (Pay Later mode)
document.addEventListener('keydown', function (e) {
    const input = e.target;

    if (input.name === 'customer_name') {
        const dropdown = document.getElementById('customer-results');
        const items = dropdown?.querySelectorAll('.result-item');
        if (!items || items.length === 0) return;

        let currentIndex = Array.from(items).findIndex(item => item.classList.contains('active'));

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (currentIndex >= 0) items[currentIndex].classList.remove('active');
            currentIndex = (currentIndex + 1) % items.length;
            items[currentIndex].classList.add('active');
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (currentIndex >= 0) items[currentIndex].classList.remove('active');
            currentIndex = (currentIndex - 1 + items.length) % items.length;
            items[currentIndex].classList.add('active');
        } else if (e.key === 'Enter') {
            const active = items[currentIndex];
            if (active) {
                e.preventDefault();
                active.click();
                document.getElementById('customer-results').innerHTML = '';

                // Move focus to item search after selection
                const firstItemSearch = document.querySelector('.item-row .item-search');
                if (firstItemSearch) {
                    firstItemSearch.focus();
                }
            }
        }
    }
});


//model 
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('invoice-summary-modal');

    
    const modalElements = {
        discount: document.querySelector('input[name="summary_discount"]'),
        cash: document.querySelector('input[name="summary_cash"]'),
        generateBtn: document.querySelector('button[name="action"][value="generate"]'),
        draftBtn: document.querySelector('button[name="action"][value="draft"]'),
    };

    // Focus discount when modal opens
    document.getElementById('open-summary-modal').addEventListener('click', function () {
        setTimeout(() => modalElements.discount?.focus(), 100);
    });
    
    
    // Handle key navigation inside modal
    modal.addEventListener('keydown', function (e) {
        const active = document.activeElement;

        if (!modal.contains(active)) return;

        // Arrow navigation
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (active === modalElements.discount) modalElements.cash?.focus();
            else if (active === modalElements.cash) modalElements.generateBtn?.focus();
            else if (active === modalElements.generateBtn) modalElements.draftBtn?.focus();
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (active === modalElements.draftBtn) modalElements.generateBtn?.focus();
            else if (active === modalElements.generateBtn) modalElements.cash?.focus();
            else if (active === modalElements.cash) modalElements.discount?.focus();
        } else if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
            if (active === modalElements.generateBtn || active === modalElements.draftBtn) {
                e.preventDefault();
                const swap = active === modalElements.generateBtn ? modalElements.draftBtn : modalElements.generateBtn;
                swap?.focus();
            }
        } else if (e.key === 'Enter') {
            // Submit the focused button
            if (active === modalElements.generateBtn || active === modalElements.draftBtn) {
                e.preventDefault();
                active.click();
            }
        }
    });
});

// --- ADD THIS NEW SCRIPT BLOCK AT THE END OF YOUR EXISTING SCRIPTS ---
document.addEventListener('DOMContentLoaded', function () {
    const bankToggle = document.getElementById('pay-via-bank-toggle');
    const bankDetails = document.getElementById('bank-payment-details');

    if (bankToggle && bankDetails) {
        bankToggle.addEventListener('change', function() {
            if (this.checked) {
                bankDetails.style.display = 'block';
            } else {
                bankDetails.style.display = 'none';
            }
        });
    }

    // ✅ START: Floating Action Button Logic
    // This connects the new floating button to the existing hidden button that opens the modal.
    const fabButton = document.getElementById('fab-summary-button');
    const openSummaryButton = document.getElementById('open-summary-modal');

    if (fabButton && openSummaryButton) {
        fabButton.addEventListener('click', function() {
            // Triggering a click on the hidden button reuses all existing logic perfectly.
            openSummaryButton.click(); 
        });
    }
    // ✅ END: Floating Action Button Logic

});

// ✅ START: ADD THIS NEW SCRIPT BLOCK FOR WHOLESALE TOGGLE CONFIRMATION
document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.getElementById('wholesale-mode-toggle');
    const modal = document.getElementById('wholesale-confirm-modal');
    const modalMessage = document.getElementById('wholesale-confirm-message');
    const yesBtn = document.getElementById('confirm-wholesale-yes');
    const noBtn = document.getElementById('confirm-wholesale-no');

    // Safety check in case elements are not found
    if (!toggle || !modal || !yesBtn || !noBtn) {
        return;
    }

    // --- Step 1: On page load, check sessionStorage and set the toggle state ---
    // This ensures the toggle's state is correct after a refresh.
    const savedMode = sessionStorage.getItem('wholesaleMode');
    if (savedMode === 'true') {
        toggle.checked = true;
    } else {
        toggle.checked = false;
    }

    // --- Step 2: Listen for a click on the toggle switch ---
    toggle.addEventListener('click', function (event) {
        // IMPORTANT: Prevent the toggle from changing its state immediately.
        // We will control its state manually after user confirmation.
        event.preventDefault();

        // Determine the action (switching ON or OFF)
        const isSwitchingOn = !toggle.checked;
        
        // Customize the confirmation message
        if (isSwitchingOn) {
            modalMessage.textContent = 'Are you sure you want to switch back to Retail mode? This will refresh the page.';
        } else {
            modalMessage.textContent = 'Are you sure you want to switch to Wholesale mode? This will refresh the page and clear any unsaved items.';
        }

        // Show the confirmation modal
        modal.style.display = 'flex';
    });

    // --- Step 3: Handle the "Yes" button click ---
    yesBtn.addEventListener('click', function () {
        // Determine the new state we want to switch to.
        const newWholesaleState = !toggle.checked;

        // Save the new state to sessionStorage.
        sessionStorage.setItem('wholesaleMode', newWholesaleState);
        
        // Reload the page. The logic in Step 1 will handle the rest.
        window.location.reload();
    });

    // --- Step 4: Handle the "No" button and overlay click ---
    function closeModal() {
        modal.style.display = 'none';
        // Since we prevented the default action, the toggle is still in its original state.
        // No further action is needed.
    }

    noBtn.addEventListener('click', closeModal);
    
    // Also allow closing the modal by clicking the background overlay
    modal.addEventListener('click', function(event) {
        if (event.target === modal) {
            closeModal();
        }
    });

    // ✅ NEW: Add listeners for the price selection modal
    const priceModal = document.getElementById('price-choice-modal');
    const priceOptionsContainer = document.getElementById('price-options');
    const closePriceModalBtn = document.getElementById('close-price-modal');

    if (priceModal) {
        // Function to close the modal
        const closePriceModal = () => {
            priceModal.style.display = 'none';
        };

        // Handle clicks on price option buttons using event delegation
        priceOptionsContainer.addEventListener('click', e => {
            if (e.target.classList.contains('price-option-btn')) {
                const selectedPrice = e.target.dataset.price;
                const targetRow = priceModal.currentTargetRow;

                if (targetRow) {
                    const unitPriceInput = targetRow.querySelector('[name$="[unit_price]"]');
                    unitPriceInput.value = selectedPrice;
                    calculateRowTotal(targetRow); // Recalculate the row and grand totals
                }
                closePriceModal();
            }
        });

        // Close modal listeners
        closePriceModalBtn.addEventListener('click', closePriceModal);
        priceModal.addEventListener('click', e => {
            if (e.target === priceModal) { // Click on overlay background
                closePriceModal();
            }
        });

        // Allow closing with the Escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === "Escape" && priceModal.style.display === 'flex') {
                closePriceModal();
            }
        });
    }


});
// ✅ END: ADD THIS NEW SCRIPT BLOCK


</script>
@endpush
