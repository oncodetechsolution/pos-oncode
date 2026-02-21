@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/billing-history.css') }}">
<link rel="stylesheet" href="{{ asset('css/procurement.css') }}"> 
@endpush

@section('content')
@include('partials._alerts') {{-- Add this to show success/error messages --}}

<div class="history-main-card">
    <div class="table-header">
        <div class="search-container">
            <input type="text" id="search-procurement" name="search" placeholder="Search...">
        </div>
        <div class="filter-controls">
            <a href="{{ route('purchase-orders.create') }}" class="btn btn-primary" style="font-size:0.9rem;font-weight:600;">Create New PO</a>
             {{-- ✅ I've added this button back as it's good UX from the history page --}}
            <a href="{{ route('grns.create') }}" class="btn primary" style="font-size:0.9rem;font-weight:600;">Create New GRN</a>
        </div>
    </div>

    <div class="tabs">
        {{-- ✅ Dynamically show the count from the paginator --}}
        <button class="tab-btn active" onclick="switchTab('po', this)">Purchase Orders ({{ $purchaseOrders->total() }})</button>
        {{-- ✅ Use total() for the paginator object --}}
        {{-- ✅ THE FIX: Calculate the total from the two separate variables --}}
        <button class="tab-btn" onclick="switchTab('grn', this)">Goods Received Notes ({{ $finalizedGrns->total() + $draftGrns->total() }})</button>
        <button class="tab-btn" onclick="switchTab('gr', this)">Returns & Adjustments ({{ $goodsReturns->total() }})</button>
    </div>

    <div id="tab-po" class="tab-content active">
        <div class="table-responsive"> {{-- Add responsive wrapper for smaller screens --}}
            <table class="invoices-table">
                <thead>
                    <tr>
                        <th><input type="checkbox"></th>
                        <th>PO Number</th>
                        <th>Supplier</th>
                        <th>Order Date</th>
                        <th>Total Amount</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    {{-- ✅ Loop through the real data from the controller --}}
                    @forelse($purchaseOrders as $po)
                        <tr>
                            <td><input type="checkbox" name="selected_po[]" value="{{ $po->id }}"></td>
                            <td>{{ $po->po_number }}</td>
                            {{-- Use optional() to prevent errors if a supplier is deleted --}}
                            <td>{{ optional($po->supplier)->name }}</td>
                            <td>{{ \Carbon\Carbon::parse($po->order_date)->format('d M, Y') }}</td>
                            <td>{{ number_format($po->total_amount, 2) }}</td>
                            <td>
                                <span class="status-badge status-{{ str_replace(' ', '-', strtolower($po->status)) }}">
                                    {{ $po->status }}
                                </span>
                            </td>
                            <td>
                                {{-- ✅ Add the correct links for view and edit actions --}}
                                <?php /* <a href="{{ route('purchase-orders.edit', $po->id) }}" class="action-btn edit-btn" title="Edit">&#9998;</a> */ ?>
                                @if ($po->status === 'Pending')
                                    {{-- If status is 'Pending', show the active edit button --}}
                                    <a href="{{ route('purchase-orders.edit', $po->id) }}" class="action-btn edit-btn" title="Edit">&#9998;</a>
                                @else
                                    {{-- Otherwise, show a disabled-looking span with a helpful title --}}
                                    <span class="action-btn edit-btn-disabled" title="Cannot edit a {{ strtolower($po->status) }} PO">&#9998;</span>
                                @endif
                                <a href="{{ route('purchase-orders.show', $po->id) }}" class="view-btn">View</a> 
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center" style="padding: 20px;">No purchase orders found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <div class="pagination-container">
            {{-- ✅ Use the custom pagination view --}}
            {{ $purchaseOrders->links('vendor.pagination.default') }}
        </div>
    </div>

    {{-- ✅ START: MODIFICATION - GRN Table --}}
    
    {{-- ✅ START: MODIFIED GRN TAB WITH SUB-TABS --}}
    <div id="tab-grn" class="tab-content">
        <div class="sub-tabs">
            <button class="sub-tab-btn active" onclick="switchSubTab('sub-tab-grn-finalized', this)">Finalized ({{ $finalizedGrns->total() }})</button>
            <button class="sub-tab-btn" onclick="switchSubTab('sub-tab-grn-drafts', this)">Drafts ({{ $draftGrns->total() }})</button>
        </div>

        {{-- Finalized GRNs --}}
        <div id="sub-tab-grn-finalized" class="sub-tab-content active">
            <div class="table-responsive">
                <table class="invoices-table">
                    <thead>
                        <tr>
                            <th>GRN Number</th>
                            <th>Related PO</th>
                            <th>Received Date</th>
                            <th>Status</th>
                            <th>Total Amount</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                         @forelse($finalizedGrns as $grn)
                            <tr>
                                <td>{{ $grn->grn_number }}</td>
                                <td>{{ optional($grn->purchaseOrder)->po_number }}</td>
                                <td>{{ \Carbon\Carbon::parse($grn->received_date)->format('d M, Y') }}</td>
                                <td>
                                    <span class="status-badge status-completed">{{ $grn->status }}</span>
                                </td>
                                <td>{{ number_format($grn->total_amount, 2) }}</td>
                                <td>
                                    <a href="{{ route('grns.show', $grn->id) }}" class="view-btn">View</a>
                                    {{-- This link will be used in Part 2 --}}
                                    <a href="{{ route('goods-returns.create', ['grn' => $grn->id]) }}" class="action-btn return-btn" title="Return Items">&#8617;</a> 
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center" style="padding: 20px;">No finalized GRNs found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="pagination-container">{{ $finalizedGrns->links('vendor.pagination.default') }}</div>
        </div>

        {{-- Draft GRNs --}}
        <div id="sub-tab-grn-drafts" class="sub-tab-content">
            <div class="table-responsive">
                <table class="invoices-table">
                     <thead>
                        <tr>
                            <th>GRN Number</th>
                            <th>Related PO</th>
                            <th>Received Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                         @forelse($draftGrns as $grn)
                            <tr>
                                <td>{{ $grn->grn_number }}</td>
                                <td>{{ optional($grn->purchaseOrder)->po_number }}</td>
                                <td>{{ \Carbon\Carbon::parse($grn->received_date)->format('d M, Y') }}</td>
                                <td>
                                    <span class="status-badge status-pending">{{ $grn->status }}</span>
                                </td>
                                <td>
                                    <a href="{{ route('grns.edit', $grn->id) }}" class="action-btn edit-btn" title="Edit">&#9998;</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center" style="padding: 20px;">No draft GRNs found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="pagination-container">{{ $draftGrns->links('vendor.pagination.default') }}</div>
        </div>
    </div>
    {{-- ✅ END: MODIFIED GRN TAB --}}

    {{-- ✅ START: NEW TAB CONTENT FOR GOODS RETURNS --}}
    <div id="tab-gr" class="tab-content">
        <div class="table-responsive">
            <table class="invoices-table">
                <thead>
                    <tr>
                        <th>Document Number</th>
                        <th>Type</th>
                        <th>Original GRN</th>
                        <th>Supplier</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                     @forelse($goodsReturns as $return)
                        <tr>
                            <td>{{ $return->return_note_number }}</td>
                            <td>
                                {{-- Add a nice visual indicator for the type --}}
                                @if($return->return_type == 'Stock Correction')
                                    <span class="status-badge status-pending">{{ $return->return_type }}</span>
                                @else
                                    <span class="status-badge status-partially-received">{{ $return->return_type }}</span>
                                @endif
                            </td>
                            <td>{{ optional($return->grn)->grn_number }}</td>
                            <td>{{ optional($return->supplier)->name }}</td>
                            <td>{{ \Carbon\Carbon::parse($return->return_date)->format('d M, Y') }}</td>
                            <td>
                                <a href="{{ route('goods-returns.show', $return->id) }}" class="view-btn">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center" style="padding: 20px;">No Goods Returns or Adjustments found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <div class="pagination-container">
            {{ $goodsReturns->links('vendor.pagination.default') }}
        </div>
    </div>
    {{-- ✅ END: NEW TAB CONTENT --}}
</div>
@endsection

@push('scripts')
<script>
    

    function switchTab(tabName, element) {
        document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
        document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
        element.classList.add('active');
        document.getElementById(`tab-${tabName}`).classList.add('active');
    }

    function switchSubTab(tabName, element) {
        // Find the parent container to scope the query selectors
        const parent = element.closest('.tab-content');
        parent.querySelectorAll('.sub-tab-btn').forEach(btn => btn.classList.remove('active'));
        parent.querySelectorAll('.sub-tab-content').forEach(content => content.classList.remove('active'));
        element.classList.add('active');
        parent.querySelector(`#${tabName}`).classList.add('active');
    }
</script>
@endpush