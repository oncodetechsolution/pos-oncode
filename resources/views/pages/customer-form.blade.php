@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/inventory-form.css') }}">
@endpush

@section('content')
<div class="inventory-form-container">
    <div class="navigation">
        <div class="left-nav">
            <a href="{{ route('customers.index') }}" class="breadcrumb">Customers</a>
            <span class="breadcrumb-separator"><i class="fa fa-angle-right" aria-hidden="true"></i></span>
            
            <a href="#" class="current-item">
                {{ isset($customer) ? 'Edit Customer' : 'Add Customer' }}
            </a>
        </div>

        <div class="actions">
            <a href="{{ route('customers.index') }}" class="btn cancel-btn">Cancel</a>
            <button type="submit" class="btn save-btn" form="customer-form">Save</button>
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


    <form id="customer-form" class="inventory-form"  method="POST" enctype="multipart/form-data"
    action="{{ isset($customer) ? route('customers.update', $customer->id) : route('customers.store') }}"   
    >
        @csrf
        @if(isset($customer))
            @method('PUT')
        @endif

        

        <div class="column">
            <label>Name <span style="font-size:0.8rem; color:red;">*</span></label>
            <input type="text" name="name" value="{{ old('name', $customer->name ?? '') }}" required>

            <label>Type</label>
            <select name="type">
                <option value="">Select Type (Optional)</option>
                <option value="retail" {{ (old('type', $customer->type ?? '') == 'retail') ? 'selected' : '' }}>Retail</option>
                <option value="wholesale" {{ (old('type', $customer->type ?? '') == 'wholesale') ? 'selected' : '' }}>Wholesale</option>
            </select>


            <label>Phone</label>
            <input type="text" name="phone" value="{{ $customer['phone'] ?? '' }}" >

            <label>Email</label>
            <input type="email" name="email" value="{{ $customer['email'] ?? '' }}" >

            <label>Address</label>
            <input type="text" name="address" value="{{ $customer['address'] ?? '' }}" >
        </div>

        <div class="column">
            <label>Image</label>
           
            <div id="drop-area" class="image-upload-box">
                <div id="preview-container">
                    @if(isset($customer) && $customer->image)
                        <img src="{{ asset('storage/' . $customer->image) }}" class="preview-img" style="width:100%;height:100%;object-fit:cover;" />
                    @else
                        <i class="fa fa-cloud-upload-alt"></i>
                        <p>Click or drag and drop</p>
                    @endif
                </div>
                <input type="file" name="image" id="fileElem" accept="image/*" style="display:none;">
            </div>

            <label>Note</label>
            <textarea name="note" rows="4">{{ $customer['note'] ?? '' }}</textarea>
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

    document.addEventListener('DOMContentLoaded', () => {
        const saveBtn = document.querySelector('.save-btn');
        const form = document.getElementById('customer-form');
        saveBtn.addEventListener('click', () => {
            form.requestSubmit();
        });
    });

    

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

    

    dropArea.addEventListener('drop', e => {
        e.preventDefault();
        fileInput.files = e.dataTransfer.files;
        handlePreview(fileInput.files[0]);
    });


    // Handle file selection
    fileInput.addEventListener('change', function () {
        if (fileInput.files.length > 0) {
            handlePreview(fileInput.files[0]);
        }
    });

    


    function handlePreview(file) {
        if (!file.type.startsWith('image/')) return;

        const reader = new FileReader();
        reader.onload = function (e) {
            const previewContainer = document.getElementById('preview-container');
            previewContainer.innerHTML = `
                <img src="${e.target.result}" class="preview-img" alt="Uploaded Image" style="object-fit:fill;width:100%;height:100%;">
            `;
        };
        reader.readAsDataURL(file);
    }

</script>
@endpush
