@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/inventory-form.css') }}">
@endpush

@section('content')
<div class="inventory-form-container">
    <div class="navigation">
        <div class="left-nav">
            <a href="{{ route('inventories.index') }}" class="breadcrumb">Inventory</a>
            <span class="breadcrumb-separator"><i class="fa fa-angle-right" aria-hidden="true"></i></span>
            <a href="{{ isset($inventory) ? route('inventories.edit', $inventory->id) : route('inventories.create') }}" class="current-item">
                {{ isset($inventory) ? 'Edit Inventory' : 'Add Inventory' }}
            </a>
        </div>

        <div class="actions">
            <a href="{{ route('inventories.index') }}" class="btn cancel-btn">Cancel</a>
            <button type="submit" class="btn save-btn">Save</button>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger" style="color: red;list-style-type:none;font-size:0.8rem;margin-bottom:10px">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="inventory-form" class="inventory-form" method="POST" enctype="multipart/form-data"
        action="{{ isset($inventory) ? route('inventories.update', $inventory->id) : route('inventories.store') }}">
        @csrf
        @if(isset($inventory))
            @method('PUT')
        @endif

        <div class="column">
            <label>Item Code / Barcode<span style="color:red">*</span></label>
            <input type="text" name="item_code" value="{{ old('item_code', $inventory->item_code ?? '') }}" required>

            <label>Name<span style="color:red">*</span></label>
            <input type="text" name="name" value="{{ old('name', $inventory->name ?? '') }}" required>

            
            {{-- MODIFIED: Replaced single price with three new price fields --}}
            <?php /* <label>Retail Price<span class="text-danger">*</span></label>
            <input type="number" step="0.01" name="retail_price" value="{{ old('retail_price', $inventory->retail_price ?? '') }}" required>

            <label>Retail Price 2 (Optional)</label>
            <input type="number" step="0.01" name="retail_price_2" value="{{ old('retail_price_2', $inventory->retail_price_2 ?? '') }}">

            <label>Retail Price 3 (Optional)</label>
            <input type="number" step="0.01" name="retail_price_3" value="{{ old('retail_price_3', $inventory->retail_price_3 ?? '') }}">

            <label>Wholesale Price (Optional)</label>
            <input type="number" step="0.01" name="wholesale_price" value="{{ old('wholesale_price', $inventory->wholesale_price ?? '') }}" placeholder="Defaults to Retail Price">

            <label>Wholesale Price 2 (Optional)</label>
            <input type="number" step="0.01" name="wholesale_price_2" value="{{ old('wholesale_price_2', $inventory->wholesale_price_2 ?? '') }}">
            
            <label>Wholesale Price 3 (Optional)</label>
            <input type="number" step="0.01" name="wholesale_price_3" value="{{ old('wholesale_price_3', $inventory->wholesale_price_3 ?? '') }}">

            */ ?>
            {{-- ✅ START: RESTRUCTURED RETAIL PRICE SECTION --}}
            <div class="price-field-group" id="retail-price-group">
                <label>Retail Price<span style="color:red">*</span></label>
                <div class="price-field-wrapper">
                    <input type="number" step="0.01" name="retail_price" value="{{ old('retail_price', $inventory->retail_price ?? '') }}" required>
                    <button type="button" class="add-price-btn" data-group="retail"><i class="fa fa-plus"></i></button>
                </div>
                {{-- Additional fields will be added here by JS --}}
                {{-- Logic to show existing fields in edit mode --}}
                @if(isset($inventory) && !empty($inventory->retail_price_2))
                <div class="price-field-wrapper">
                    <input type="number" step="0.01" name="retail_price_2" value="{{ old('retail_price_2', $inventory->retail_price_2) }}">
                </div>
                @endif
                @if(isset($inventory) && !empty($inventory->retail_price_3))
                <div class="price-field-wrapper">
                    <input type="number" step="0.01" name="retail_price_3" value="{{ old('retail_price_3', $inventory->retail_price_3) }}">
                </div>
                @endif
            </div>
            {{-- ✅ END: RESTRUCTURED RETAIL PRICE SECTION --}}

            {{-- ✅ START: RESTRUCTURED WHOLESALE PRICE SECTION --}}
            <div class="price-field-group" id="wholesale-price-group">
                <label>Wholesale Price (Optional)</label>
                <div class="price-field-wrapper">
                    <input type="number" step="0.01" name="wholesale_price" value="{{ old('wholesale_price', $inventory->wholesale_price ?? '') }}" placeholder="Defaults to Retail Price">
                    <button type="button" class="add-price-btn" data-group="wholesale"><i class="fa fa-plus"></i></button>
                </div>
                @if(isset($inventory) && !empty($inventory->wholesale_price_2))
                <div class="price-field-wrapper">
                    <input type="number" step="0.01" name="wholesale_price_2" value="{{ old('wholesale_price_2', $inventory->wholesale_price_2) }}">
                </div>
                @endif
                @if(isset($inventory) && !empty($inventory->wholesale_price_3))
                <div class="price-field-wrapper">
                    <input type="number" step="0.01" name="wholesale_price_3" value="{{ old('wholesale_price_3', $inventory->wholesale_price_3) }}">
                </div>
                @endif
            </div>
            {{-- ✅ END: RESTRUCTURED WHOLESALE PRICE SECTION --}}
            
            <label>Description</label>
            <textarea name="description" rows="4">{{ old('description', $inventory->description ?? '') }}</textarea>

            
        </div>

        <div class="column">
            <?php /*<label>Cost (Optional)</label>
            <input type="number" step="0.01" name="cost" value="{{ old('cost', $inventory->cost ?? '') }}">

            <label>Cost 2 (Optional)</label>
            <input type="number" step="0.01" name="cost_2" value="{{ old('cost_2', $inventory->cost_2 ?? '') }}">

            <label>Cost 3 (Optional)</label>
            <input type="number" step="0.01" name="cost_3" value="{{ old('cost_3', $inventory->cost_3 ?? '') }}">
            */ ?>
            {{-- ✅ START: RESTRUCTURED COST SECTION --}}
            <div class="price-field-group" id="cost-price-group">
                <label>Cost (Optional)</label>
                <div class="price-field-wrapper">
                    <input type="number" step="0.01" name="cost" value="{{ old('cost', $inventory->cost ?? '') }}">
                    <button type="button" class="add-price-btn" data-group="cost"><i class="fa fa-plus"></i></button>
                </div>
                @if(isset($inventory) && !empty($inventory->cost_2))
                <div class="price-field-wrapper">
                    <input type="number" step="0.01" name="cost_2" value="{{ old('cost_2', $inventory->cost_2) }}">
                </div>
                @endif
                @if(isset($inventory) && !empty($inventory->cost_3))
                <div class="price-field-wrapper">
                    <input type="number" step="0.01" name="cost_3" value="{{ old('cost_3', $inventory->cost_3) }}">
                </div>
                @endif
            </div>
            {{-- ✅ END: RESTRUCTURED COST SECTION --}}


            
            <label>Tax (%)</label>
            <input type="number" step="0.01" name="tax" value="{{ old('tax', $inventory->tax ?? '') }}">

            <label>Supplier (optional)</label>
            <select name="supplier_id" class="form-control" style="height: 38px;">
                <option value="">-- No Supplier --</option>
                @foreach($suppliers as $supplier)
                    <option value="{{ $supplier->id }}"
                        {{ old('supplier_id', $inventory->supplier_id ?? '') == $supplier->id ? 'selected' : '' }}>
                        {{ $supplier->name }} ({{ $supplier->email }})
                    </option>
                @endforeach
            </select>

            <label>Category</label>
            <input type="text" name="category" value="{{ old('category', $inventory->category ?? '') }}" >

            <label style="color:gray;">Stock Quantity</label>
            <input type="number" name="stock_quantity" value="{{ old('stock_quantity', $inventory->stock_quantity ?? '') }}" disabled>
            <small class="form-text text-muted" style="display: block; margin-top: -5px; font-size: 0.75rem;">
                Stock is updated automatically through Purchases and Sales.
            </small>


            <label>Image</label>
            
            <div id="drop-area" class="image-upload-box">
                <div id="preview-container">
                    @if(isset($inventory) && $inventory->image)
                        <img src="{{ asset('storage/' . $inventory->image) }}" class="preview-img" style="width:100%;height:100%;object-fit:cover;" />
                    @else
                        <i class="fa fa-cloud-upload-alt"></i>
                        <p>Click or drag and drop</p>
                    @endif
                </div>
                <input type="file" name="image" id="fileElem" accept="image/*" style="display:none;">
            </div>

        </div>
    </form>


</div>
@endsection

@push('scripts')
<script>
    const dropArea = document.getElementById('drop-area');
    const fileInput = document.getElementById('fileElem');

    const previewContainer = document.getElementById('preview-container');

    dropArea.addEventListener('click', () => fileInput.click());

    ['dragenter', 'dragover'].forEach(event => {
        dropArea.addEventListener(event, e => {
            e.preventDefault();
            dropArea.classList.add('highlight');
        });
    });

    ['dragleave', 'drop'].forEach(event => {
        dropArea.addEventListener(event, e => {
            e.preventDefault();
            dropArea.classList.remove('highlight');
        });
    });

    
    // Handle drop
    
    dropArea.addEventListener('drop', e => {
        e.preventDefault();
        fileInput.files = e.dataTransfer.files;
        handlePreview(fileInput.files[0]);
    });

    // Handle file selection
    

    fileInput.addEventListener('change', () => {
        if (fileInput.files.length > 0) {
            handlePreview(fileInput.files[0]);
        }
    });


    function handlePreview(file) {
        if (!file.type.startsWith('image/')) return;

        const reader = new FileReader();
        reader.onload = function(e) {
            previewContainer.innerHTML = `
                <img src="${e.target.result}" class="preview-img" alt="Uploaded Image" style="object-fit:fill;width:100%;height:100%;">
            `;
        };
        reader.readAsDataURL(file);
    }

    // Submit the form when external Save button is clicked
    document.addEventListener('DOMContentLoaded', () => {
        const saveBtn = document.querySelector('.save-btn'); // Your Save button
        const form = document.getElementById('inventory-form'); // Your form

        saveBtn.addEventListener('click', () => {
            form.requestSubmit();  // Submits the form, triggers validation, works for both add and edit
        });
    });

    // ✅ START: CORRECTED SCRIPT FOR DYNAMIC PRICE FIELDS
    document.addEventListener('DOMContentLoaded', function() {

        // This function sets up the initial visibility of fields and buttons
        function setupInitialVisibility() {
            ['retail', 'wholesale', 'cost'].forEach(groupName => {
                const groupContainer = document.getElementById(`${groupName}-price-group`);
                if (!groupContainer) return;

                const allFields = Array.from(groupContainer.querySelectorAll('.price-field-wrapper'));
                const addButton = groupContainer.querySelector('.add-price-btn');

                // In "add" mode (no inventory data), hide all but the first field
                // We use Blade to check if we are in edit mode
                if (!{{ isset($inventory) ? 'true' : 'false' }}) {
                    allFields.forEach((field, index) => {
                        if (index > 0) { // Hide all fields except the first one
                            // Create the additional fields but keep them hidden
                            field.style.display = 'none';
                        }
                    });
                }
                
                // If 3 fields are already visible (from edit mode), hide the add button
                const visibleFields = allFields.filter(field => field.style.display !== 'none');
                if (visibleFields.length >= 3 && addButton) {
                    addButton.style.display = 'none';
                }
            });
        }

        // This function dynamically creates the 2nd and 3rd fields on demand for "add" mode
        function ensureExtraFieldsExist(groupName) {
            const groupContainer = document.getElementById(`${groupName}-price-group`);
            if (!groupContainer) return;

            let fieldCount = groupContainer.querySelectorAll('.price-field-wrapper').length;

            // Add fields until we have 3 total, but keep them hidden
            while (fieldCount < 3) {
                const nextIndex = fieldCount + 1;
                const fieldName = `${groupName}_${nextIndex}`;
                
                const newFieldWrapper = document.createElement('div');
                newFieldWrapper.className = 'price-field-wrapper';
                newFieldWrapper.innerHTML = `<input type="number" step="0.01" name="${fieldName}" placeholder="${groupName.charAt(0).toUpperCase() + groupName.slice(1)} ${nextIndex} (Optional)">`;
                newFieldWrapper.style.display = 'none'; // Start hidden
                groupContainer.appendChild(newFieldWrapper);
                fieldCount++;
            }
        }

        // Add event listeners to all "add" buttons
        document.querySelectorAll('.add-price-btn').forEach(button => {
            button.addEventListener('click', function() {
                const groupName = this.dataset.group;
                
                // On first click in "add" mode, generate the hidden fields
                if (!{{ isset($inventory) ? 'true' : 'false' }}) {
                    ensureExtraFieldsExist(groupName);
                }

                const groupContainer = document.getElementById(`${groupName}-price-group`);
                const hiddenField = groupContainer.querySelector('.price-field-wrapper[style*="display: none"]');

                if (hiddenField) {
                    hiddenField.style.display = 'flex';
                }

                // ✅ THE FIX IS HERE:
                // Count VISIBLE fields. Hide the button ONLY when 3 fields are visible.
                const visibleFields = groupContainer.querySelectorAll('.price-field-wrapper:not([style*="display: none"])').length;
                if (visibleFields >= 3) {
                    this.style.display = 'none';
                }
            });
        });
        
        // Run the setup on page load
        setupInitialVisibility();
    });
    // ✅ END: CORRECTED SCRIPT

</script>
@endpush
