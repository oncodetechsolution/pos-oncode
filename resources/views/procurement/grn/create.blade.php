@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/billing.css') }}">
<link rel="stylesheet" href="{{ asset('css/procurement.css') }}">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
@endpush

@section('content')
<div class="billing-container">
    <div class="billing-header">
        <h2>New Goods Received Note (GRN)</h2>
        <a href="{{ route('procurement.history') }}" class="btn dark">GRN History</a>
    </div>

    <form action="{{ route('grns.store') }}" method="POST" id="grnForm">
        @csrf
        <div class="form-card">
            
            <!-- Step 1: PO Selection -->
            <div class="grn-po-selection">
                <div class="row">
                    {{-- ✅ START: ENHANCEMENT - Manual GRN Number --}}
                    <div class="col">
                        <label>GRN Number</label>
                        <input type="text" name="grn_number" placeholder="Enter GRN Number or leave for auto-generation" value="{{ old('grn_number') }}" required>
                        @error('grn_number') <div class="text-danger">{{ $message }}</div> @enderror
                    </div>
                    {{-- ✅ END: ENHANCEMENT --}}
                    <div class="col">
                        <label>Select Purchase Order</label>
                        <div class="input-group">
                            <input type="hidden" name="purchase_order_id" id="purchase_order_id">
                            <input type="text" id="po-search" placeholder="Search by PO Number (e.g., PO-2024-001)" autocomplete="off">
                            <div class="search-results" id="po-results"></div>
                            @error('purchase_order_id') <div class="text-danger">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
                <div class="grn-po-details" id="po-details-display">
                    <div class="detail-item"><strong>Supplier:</strong> <span id="po-supplier"></span></div>
                    <div class="detail-item"><strong>Order Date:</strong> <span id="po-date"></span></div>
                    <div class="detail-item"><strong>PO Total:</strong> <span id="po-total"></span></div>
                </div>
            </div>

            <!-- Step 2: GRN Details & Items -->
            <div id="grn-items-section" style="display: none;">
                <div class="row" style="margin-bottom: 25px;">
                    <div class="col">
                        <label>GRN Date</label>
                        <input type="date" name="received_date" value="{{ old('received_date', now()->toDateString()) }}" required>
                        @error('received_date') <div class="text-danger">{{ $message }}</div> @enderror
                    </div>
                     
                    {{-- ✅ START: CHANGED TO TEXT INPUTS --}}
                    <div class="col">
                        <label>Received By</label>
                        <input type="text" name="received_by" class="col" value="{{ old('received_by', Auth::user()->name) }}" required>
                        @error('received_by') <div class="text-danger">{{ $message }}</div> @enderror
                    </div>
                    <div class="col">
                        <label>Checked By (Optional)</label>
                        <input type="text" name="checked_by" class="col" value="{{ old('checked_by', Auth::user()->name) }}">
                        @error('checked_by') <div class="text-danger">{{ $message }}</div> @enderror
                    </div>
                    {{-- ✅ END: CHANGED TO TEXT INPUTS --}}
                </div>

                {{-- ✅ ENHANCEMENT 1: Styled Header --}}
                <h4 class="grn-items-header">Items Received</h4>
                
                {{-- ✅ ENHANCEMENT 1 & 2: Professionally Styled Table with Financials --}}
                <table class="grn-items-table">
                    <thead>
                        <tr>
                            <th class="col-product">Product</th>
                            <th class="col-qty">Ordered</th>
                            <th class="col-qty">Received</th>
                            <th class="col-financial">Price</th>
                            <th class="col-financial">Total</th>
                            <th class="col-comments">Comments</th>
                        </tr>
                    </thead>
                    <tbody id="grn-items-tbody">
                        <!-- Items from selected PO will be injected here by JavaScript -->
                    </tbody>
                </table>
                
                <div class="grn-summary">
                    <div class="grn-total-box">
                        <div class="grn-total-row">
                            <strong>Subtotal</strong>
                            <span id="grn-subtotal">0.00</span>
                        </div>
                        <div class="grn-total-row">
                            <strong>Total Tax</strong>
                            <span id="grn-tax">0.00</span>
                        </div>
                        <div class="grn-total-row">
                            <strong>Total Discount</strong>
                            <span id="grn-discount">0.00</span>
                        </div>
                        <div class="grn-total-row">
                            <strong class="grn-grand-total">GRN Total</strong>
                            <span class="grn-grand-total" id="grn-grand-total">0.00</span>
                        </div>
                    </div>
                </div>

                {{-- ✅ ENHANCEMENT 5: Kept the general notes section --}}
                <div class="col" style="margin-top: 25px;">
                    <label>General Notes / Remarks</label>
                    <textarea name="notes" rows="3" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 6px;"></textarea>
                </div>

                <?php /* <div class="modal-actions" style="margin-top: 30px; border-top: 1px solid #EDEFF2; padding-top: 20px;">
                    <button type="submit" class="btn primary">Finalize and Update Stock</button>
                </div> */ ?>
                {{-- ✅ START: MODIFIED ACTION BUTTONS --}}
                <div class="modal-actions" style="margin-top: 30px; border-top: 1px solid #EDEFF2; padding-top: 20px; display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="submit" name="action" value="finalize" class="btn primary">Save GRN</button>
                    <button type="submit" name="action" value="draft" class="btn secondary" style="border:1px solid #0F4C81;color:#0F4C81;background:none;">Draft</button>

                </div>
                {{-- ✅ END: MODIFIED ACTION BUTTONS --}}
                
                @error('items') <div class="text-danger" style="margin-bottom: 10px;">{{ $message }}</div> @enderror
            </div>
        </div>
    </form>

    
    <div class="pending-po-section">
        <h3>Pending Purchase Orders</h3>
        <div class="history-main-card" style="padding: 0;">
            <table class="pending-po-table">
                <thead>
                    <tr>
                        <th>PO Number</th>
                        <th>Supplier</th>
                        <th>Order Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody id="pending-po-tbody">
                    @forelse($pendingPOs as $po)
                        <tr>
                            <td>
                                {{-- ✅ The data-po-id attribute is key --}}
                                <a href="#" class="po-link" data-po-id="{{ $po->id }}">{{ $po->po_number }}</a>
                            </td>
                            <td>{{ optional($po->supplier)->name }}</td>
                            <td>{{ \Carbon\Carbon::parse($po->order_date)->format('d M, Y') }}</td>
                            <td>
                                <span class="status-badge status-{{ str_replace(' ', '-', strtolower($po->status)) }}">
                                    {{ $po->status }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="text-align: center; padding: 20px;">No pending purchase orders found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <?php /* <div class="pagination-container">
            {{ $pendingPOs->links() }}
        </div> */ ?>
        {{-- ✅ THE FIX: Specify the custom pagination view --}}
        <div class="pagination-container">
            {{ $pendingPOs->links('vendor.pagination.default') }}
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const poSearchInput = document.getElementById('po-search');
    const poResultsContainer = document.getElementById('po-results');
    const poDetailsDisplay = document.getElementById('po-details-display');
    const grnItemsSection = document.getElementById('grn-items-section');
    const grnItemsTbody = document.getElementById('grn-items-tbody');
    const currencySymbol = '{{ $currencySymbol ?? '$' }}';

    // --- Live Search Logic ---

    poSearchInput.addEventListener('input', function() {
        console.log('Input event fired! Searching for:', this.value); 

        const query = this.value.trim();
        poResultsContainer.innerHTML = '';
        if (query.length < 2) return;

        fetch(`{{ route('purchase-orders.search') }}?q=${encodeURIComponent(query)}`)
            .then(response => response.json())
            .then(data => {
                data.forEach(po => {
                    const div = document.createElement('div');
                    div.className = 'result-item';
                    // ✅ FIX: Access the 'name' property of the supplier object
                    const supplierName = po.supplier ? po.supplier.name : 'N/A';
                    div.textContent = `${po.po_number} - ${supplierName}`;
                    div.addEventListener('click', () => fetchAndSelectPO(po.id));
                    poResultsContainer.appendChild(div);
                });
            });
    });

    // --- Table Click Logic ---
    const poTableBody = document.getElementById('pending-po-tbody');
    poTableBody.addEventListener('click', function(e) {
        if (e.target.classList.contains('po-link')) {
            e.preventDefault();
            const poId = e.target.dataset.poId;
            if (poId) {
                fetchAndSelectPO(poId);
            }
        }
    });

    // --- Central Function to Fetch PO Details ---
    function fetchAndSelectPO(poId) {
        // Optional: Add a loading indicator for better UX
        poSearchInput.placeholder = 'Loading PO details...';

        fetch(`/procurement/purchase-orders/json/${poId}`)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Purchase Order not found.');
                }
                return response.json();
            })
            .then(poData => {
                selectPO(poData); // Call the form-populating function
                window.scrollTo({ top: 0, behavior: 'smooth' });
            })
            .catch(error => {
                console.error('Error fetching PO:', error);
                alert('Could not fetch Purchase Order details. Please try again.');
            })
            .finally(() => {
                // Reset placeholder
                poSearchInput.placeholder = 'Search by PO Number...';
            });
    }

    // --- Form Populating Function (this remains mostly the same) ---
    // function selectPO(po) {
    //     document.getElementById('purchase_order_id').value = po.id;
    //     poSearchInput.value = po.po_number;
    //     poResultsContainer.innerHTML = '';

    //     document.getElementById('po-supplier').textContent = po.supplier;
    //     document.getElementById('po-date').textContent = po.date;
    //     document.getElementById('po-total').textContent = `${currencySymbol}${po.total}`;
    //     poDetailsDisplay.style.display = 'grid';

    //     grnItemsTbody.innerHTML = '';
    //     po.items.forEach((item, index) => {
    //         const tr = document.createElement('tr');
    //         tr.dataset.price = item.price;
    //         tr.dataset.taxPercent = item.tax_percent;
    //         tr.dataset.discount = item.ordered > 0 ? (item.discount / item.ordered) : 0;

    //         tr.innerHTML = `
    //             <td class="col-product">
    //                 <input type="hidden" name="items[${index}][product_id]" value="${item.product_id}">
    //                 ${item.name}
    //             </td>
    //             <td class="col-qty">${item.ordered}</td>
    //             <td class="col-qty">
    //                 <input type="number" name="items[${index}][quantity_received]" class="qty-received-input" value="${item.ordered}" min="0" max="${item.ordered}" required>
    //             </td>
    //             <td class="col-financial">${parseFloat(item.price).toFixed(2)}</td>
    //             <td class="col-financial row-total">0.00</td>
    //             <td class="col-comments">
    //                 <input type="text" name="items[${index}][comment]" class="item-comment-input" placeholder="e.g., box damaged...">
    //             </td>
    //         `;
    //         grnItemsTbody.appendChild(tr);
    //     });

    //     grnItemsSection.style.display = 'block';
    //     calculateAllTotals();
    // }

    // --- Form Populating Function (THIS IS THE FIX) ---
    function selectPO(po) {
        document.getElementById('purchase_order_id').value = po.id;
        poSearchInput.value = po.po_number;
        poResultsContainer.innerHTML = '';

        document.getElementById('po-supplier').textContent = po.supplier;
        document.getElementById('po-date').textContent = po.date;
        document.getElementById('po-total').textContent = `${currencySymbol}${po.total}`;
        poDetailsDisplay.style.display = 'grid';

        grnItemsTbody.innerHTML = '';
        po.items.forEach((item, index) => {
            // Skip items that have been fully received
            if (item.outstanding <= 0) {
                return; // This is a 'continue' in a forEach loop
            }

            const tr = document.createElement('tr');
            // Store original PO data on the row for live calculation
            tr.dataset.price = item.price;
            tr.dataset.taxPercent = item.tax_percent;
            tr.dataset.discount = item.ordered > 0 ? (item.discount / item.ordered) : 0;

            // ✅ START: THE CRITICAL FIX
            // We are adding hidden inputs for all the data that needs to be submitted.
            // The visible parts are now just for display.
            // tr.innerHTML = `
            //     <td class="col-product">
            //         ${item.name || 'Unknown Item'}
            //         <input type="hidden" name="items[${index}][product_id]" value="${item.product_id}">
            //     </td>
            //     <td class="col-qty">${item.ordered}</td>
            //     <td class="col-qty">
            //         <input type="number" name="items[${index}][quantity_received]" class="qty-received-input" value="${item.ordered}" min="0" max="${item.ordered}" required>
            //     </td>
            //     <td class="col-financial">${parseFloat(item.price).toFixed(2)}</td>
            //     <td class="col-financial row-total">0.00</td>
            //     <td class="col-comments">
            //         <input type="text" name="items[${index}][comment]" class="item-comment-input" placeholder="e.g., box damaged...">
            //     </td>
            // `;
            // ✅ END: THE CRITICAL FIX
            // ✅ START: THE CRITICAL FIX
            tr.innerHTML = `
                <td class="col-product">
                    ${item.name || 'Unknown Item'}
                    <input type="hidden" name="items[${index}][product_id]" value="${item.product_id}">
                </td>
                <td class="col-qty">
                    ${item.ordered}
                    ${item.previously_received > 0 ? `<br><small class="text-muted">(${item.previously_received} received)</small>` : ''}
                </td>
                <td class="col-qty">
                    <input 
                        type="number" 
                        name="items[${index}][quantity_received]" 
                        class="qty-received-input" 
                        value="${item.outstanding}" 
                        min="0" 
                        max="${item.outstanding}" 
                        required>
                </td>
                <td class="col-financial">${parseFloat(item.price).toFixed(2)}</td>
                <td class="col-financial row-total">0.00</td>
                <td class="col-comments">
                    <input type="text" name="items[${index}][comment]" class="item-comment-input" placeholder="e.g., box damaged...">
                </td>
            `;
            // ✅ END: THE CRITICAL FIX


            grnItemsTbody.appendChild(tr);
        });

        grnItemsSection.style.display = 'block';
        calculateAllTotals();
    }

    // --- Calculation Logic (this remains exactly the same) ---
    grnItemsTbody.addEventListener('input', function(e) {
        if (e.target.classList.contains('qty-received-input')) {
            calculateAllTotals();
        }
    });

    function calculateAllTotals() {
        let subtotal = 0;
        let totalTax = 0;
        let totalDiscount = 0;

        grnItemsTbody.querySelectorAll('tr').forEach(tr => {
            const receivedQty = parseFloat(tr.querySelector('.qty-received-input').value) || 0;
            const price = parseFloat(tr.dataset.price) || 0;
            const taxPercent = parseFloat(tr.dataset.taxPercent) || 0;
            const perItemDiscount = parseFloat(tr.dataset.discount) || 0;

            const rowSubtotal = receivedQty * price;
            const rowTax = rowSubtotal * (taxPercent / 100);
            const rowDiscount = receivedQty * perItemDiscount;

            const rowTotal = (rowSubtotal + rowTax) - rowDiscount;
            
            tr.querySelector('.row-total').textContent = rowTotal.toFixed(2);

            subtotal += rowSubtotal;
            totalTax += rowTax;
            totalDiscount += rowDiscount;
        });

        const grandTotal = (subtotal + totalTax) - totalDiscount;

        document.getElementById('grn-subtotal').textContent = subtotal.toFixed(2);
        document.getElementById('grn-tax').textContent = totalTax.toFixed(2);
        document.getElementById('grn-discount').textContent = totalDiscount.toFixed(2);
        document.getElementById('grn-grand-total').textContent = `${currencySymbol} ${grandTotal.toFixed(2)}`;
    }
});
</script>
@endpush