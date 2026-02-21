@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/billing.css') }}">
<link rel="stylesheet" href="{{ asset('css/procurement.css') }}">
@endpush

@section('content')
<div class="billing-container">
    <div class="billing-header">
        <h2>New Stock Adjustment / Goods Return</h2>
        <a href="{{ route('procurement.history') }}" class="btn dark">Back to History</a>
    </div>

    <form action="{{ route('goods-returns.store') }}" method="POST">
        @csrf
        <input type="hidden" name="grn_id" value="{{ $grn->id }}">
        <div class="form-card">
            
            <div class="grn-po-selection">
                <h4>Return Details</h4>
                <div class="row">
                    {{-- ✅ START: NEW RETURN TYPE FIELD --}}
                    <div class="col">
                        <label>Type of Adjustment</label>
                        <select name="return_type" required class="form-control">
                            <option value="Purchase Return">Purchase Return (Returning to Supplier)</option>
                            <option value="Stock Correction">Stock Correction (e.g., Data Entry Error)</option>
                        </select>
                        @error('return_type') <div class="text-danger">{{ $message }}</div> @enderror
                    </div>
                    {{-- ✅ END: NEW RETURN TYPE FIELD --}}
                    <div class="col">
                        <label>Document Number</label>
                        <input type="text" name="return_note_number" value="{{ old('return_note_number', 'RTN-' . time()) }}" required>
                        @error('return_note_number') <div class="text-danger">{{ $message }}</div> @enderror
                    </div>
                    <div class="col">
                        <label>Adjustment Date</label>
                        <input type="date" name="return_date" value="{{ old('return_date', now()->toDateString()) }}" required>
                        @error('return_date') <div class="text-danger">{{ $message }}</div> @enderror
                    </div>
                </div>
                <div class="grn-po-details" style="display: grid;">
                    <div class="detail-item"><strong>Original GRN:</strong> <span>{{ $grn->grn_number }}</span></div>
                    <div class="detail-item"><strong>Related PO:</strong> <span>{{ $grn->purchaseOrder->po_number }}</span></div>
                    <div class="detail-item"><strong>Supplier:</strong> <span>{{ optional($grn->purchaseOrder->supplier)->name }}</span></div>
                </div>
            </div>

            <h4 class="grn-items-header">Items to Adjust</h4>
            @error('items') <div class="text-danger" style="margin-bottom: 10px;">{{ $message }}</div> @enderror
            
            <table class="grn-items-table">
                {{-- Table content remains exactly the same --}}
                <thead>
                    <tr>
                        <th class="col-product">Product</th>
                        <th class="col-qty">Originally Received</th>
                        <th class="col-qty">Quantity to Adjust/Return</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($grn->items as $index => $item)
                        @if($item->quantity_received > 0)
                        <tr>
                            <td class="col-product">{{ $item->inventory->name }}</td>
                            <td class="col-qty">{{ $item->quantity_received }}</td>
                            <td class="col-qty">
                                <input type="hidden" name="items[{{$index}}][inventory_id]" value="{{ $item->inventory_id }}">
                                <input type="hidden" name="items[{{$index}}][max_returnable]" value="{{ $item->quantity_received }}">
                                <input type="number" name="items[{{$index}}][quantity_returned]" class="qty-received-input" value="0" min="0" max="{{ $item->quantity_received }}" required>
                                @error('items.'.$index.'.quantity_returned') <div class="text-danger" style="font-size: 0.8rem;">{{ $message }}</div> @enderror
                            </td>
                        </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>

            <div class="col" style="margin-top: 25px;">
                <label>Reason for Adjustment/Return (Required)</label>
                <textarea name="reason" rows="4" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 6px;" required placeholder="e.g., '5 items were damaged' or 'Correcting data entry error from GRN'">{{ old('reason') }}</textarea>
                @error('reason') <div class="text-danger">{{ $message }}</div> @enderror
            </div>

            <div class="modal-actions" style="margin-top: 30px; border-top: 1px solid #EDEFF2; padding-top: 20px;">
                <button type="submit" class="btn primary">Save & Adjust Stock</button>
            </div>
        </div>
    form>
</div>
@endsection