@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/billing.css') }}">
<link rel="stylesheet" href="{{ asset('css/procurement.css') }}">
@endpush

@section('content')
<div class="billing-container">
    <div class="billing-header">
        <h2>Edit Draft GRN ({{ $grn->grn_number }})</h2>
        <a href="{{ route('procurement.history') }}" class="btn dark">Back to History</a>
    </div>

    <form action="{{ route('grns.update', $grn->id) }}" method="POST" id="grnForm">
        @csrf
        @method('PUT')
        <div class="form-card">
            
            <div class="grn-po-selection">
                <div class="row">
                    <div class="col">
                        <label>GRN Number</label>
                        <input type="text" name="grn_number" value="{{ old('grn_number', $grn->grn_number) }}" required>
                        @error('grn_number') <div class="text-danger">{{ $message }}</div> @enderror
                    </div>
                    <div class="col">
                        <label>Selected Purchase Order</label>
                        <input type="hidden" name="purchase_order_id" id="purchase_order_id" value="{{ $grn->purchase_order_id }}">
                        <input type="text" value="{{ $grn->purchaseOrder->po_number }}" readonly disabled>
                    </div>
                </div>
                <div class="grn-po-details" id="po-details-display" style="display: grid;">
                    <div class="detail-item"><strong>Supplier:</strong> <span id="po-supplier">{{ optional($grn->purchaseOrder->supplier)->name }}</span></div>
                    <div class="detail-item"><strong>Order Date:</strong> <span id="po-date">{{ $grn->purchaseOrder->order_date }}</span></div>
                </div>
            </div>

            <div id="grn-items-section">
                <div class="row" style="margin-bottom: 25px;">
                    <div class="col">
                        <label>GRN Date</label>
                        <input type="date" name="received_date" value="{{ old('received_date', $grn->received_date) }}" required>
                        @error('received_date') <div class="text-danger">{{ $message }}</div> @enderror
                    </div>
                    <div class="col">
                        <label>Received By</label>
                        <input type="text" name="received_by" value="{{ old('received_by', $grn->received_by) }}">
                        @error('received_by') <div class="text-danger">{{ $message }}</div> @enderror
                    </div>
                    <div class="col">
                        <label>Checked By (Optional)</label>
                        <input type="text" name="checked_by" value="{{ old('checked_by', $grn->checked_by) }}">
                        @error('checked_by') <div class="text-danger">{{ $message }}</div> @enderror
                    </div>
                </div>

                <h4 class="grn-items-header">Items Received</h4>
                <table class="grn-items-table">
                    <thead>
                        <tr>
                            <th class="col-product">Product</th>
                            <th class="col-qty">Ordered</th>
                            <th class="col-qty">Received</th>
                            <th class="col-comments">Comments</th>
                        </tr>
                    </thead>
                    <tbody id="grn-items-tbody">
                        @foreach($grn->items as $index => $item)
                        <tr>
                            <td class="col-product">
                                <input type="hidden" name="items[{{ $index }}][product_id]" value="{{ $item->inventory_id }}">
                                {{ $item->inventory->name }}
                            </td>
                            <td class="col-qty">{{ $item->quantity_ordered }}</td>
                            <td class="col-qty">
                                <input type="number" name="items[{{ $index }}][quantity_received]" class="qty-received-input" value="{{ $item->quantity_received }}" min="0" max="{{ $item->quantity_ordered }}" required>
                            </td>
                            <td class="col-comments">
                                <input type="text" name="items[{{ $index }}][comment]" class="item-comment-input" value="{{ $item->comment }}" placeholder="e.g., box damaged...">
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="col" style="margin-top: 25px;">
                    <label>General Notes / Remarks</label>
                    <textarea name="notes" rows="3" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 6px;">{{ old('notes', $grn->notes) }}</textarea>
                </div>

                <div class="modal-actions" style="margin-top: 30px; border-top: 1px solid #EDEFF2; padding-top: 20px; display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="submit" name="action" value="draft" class="btn secondary">Update Draft</button>
                    <button type="submit" name="action" value="finalize" class="btn primary">Finalize & Update Stock</button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection