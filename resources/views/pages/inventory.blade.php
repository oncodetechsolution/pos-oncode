@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/inventory.css') }}">
<link rel="stylesheet" href="{{ asset('css/import-model.css') }}">
@endpush

@section('content')
<div class="inventory-container">
    <h1 class="title">Inventory Management</h1>
   
    <div class="top-bar">
        <button class="btn delete-btn">Delete</button>

        <div class="dropdown">
            <button class="btn filter-toggle">Filter by Category <i class="fa fa-caret-down" aria-hidden="true"></i></button>
            {{--<div class="dropdown-menu">
                <a href="#" data-category="All">All</a>
                <a href="#" data-category="Category 1">Category 1</a>
                <a href="#" data-category="Category 2">Category 2</a>
                <a href="#" data-category="Category 3">Category 3</a>
            </div>--}}
            <div class="dropdown-menu">
                {{-- ✅ THE FIX: Replace the hardcoded list with a dynamic loop --}}
                <a href="#" data-category="All">All</a>
                @if(isset($categories) && $categories->count() > 0)
                    @foreach($categories as $category)
                        <a href="#" data-category="{{ $category }}">{{ $category }}</a>
                    @endforeach
                @endif
            </div>

        </div>

        <div class="dropdown">
            <button class="btn export-toggle">Export <i class="fa fa-caret-down" aria-hidden="true"></i></button>
            <div class="dropdown-menu">
                <a href="#">Export All Records</a>
                <a href="#">Export Filtered Records</a>
                <a href="#">Export Selected Records</a>
            </div>
        </div>

        {{-- ✅ ADD: The new Import button --}}
        <button id="openImportModalBtn" class="btn import-btn"><i class="fa-solid fa-file-import"></i> Import</button>

        <button class="btn add-btn" onclick="window.location='{{ route('inventories.create') }}'"><i class="fas fa-plus-circle"></i> Add</button>

    </div>
    @if(session('success'))
        <div class="alert alert-success" style="color: green;font-size:0.8rem;margin-bottom:10px">{{ session('success') }}</div>
    @endif

    <form id="deleteForm" method="POST" action="{{ route('inventories.destroy') }}">
        @csrf
        @method('DELETE')
        <input type="hidden" name="ids[]" id="deleteIds">
    </form>

    <table class="inventory-table">
        <thead>
            <tr>
                <th></th>
                <th>Item Code</th>
                <th>Image</th>
                <th>Name</th>
                <th>Supplier</th>
                <th>Stock</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            
            @if(isset($inventories) && count($inventories) > 0)
                @foreach ($inventories  as $item)
                <tr class="{{ $item['stock_quantity'] <= 20 ? 'low-stock' : '' }}" data-category="{{ $item['category'] }}">
                    <td><input type="checkbox" class="checkbox" value="{{ $item['id'] }}"></td>
                    <td>{{ $item['item_code'] }}</td>
                    <td>
                        <div class="image-container">
                            
                            {{--@if($item->image)
                               <?php /* <img src="{{ asset('storage/' . $item->image) }}" alt="Image" style="max-width: 200px;">*/?>
                               <img src="{{ route('inventories.image', $item->id) }}" alt="Image" style="max-width: 200px;">

                            @endif--}}
                            @if($item->image)
                                <img src="{{ route('inventories.image', $item->id) }}" alt="{{ $item->name }}">
                            @else
                                {{-- This is the new placeholder --}}
                                <div class="image-placeholder">Image</div>
                            @endif
                        </div>
                    </td>
                    <td>{{ $item['name'] }}</br><span style="color:gray;font-size:0.8rem">{{ $item['category'] }}</span></td>
                    <td>{{ $item->supplier_id ? $item->supplier->name : 'N/A' }}</td>
                    <td>{{ $item['stock_quantity'] }}</td>
                    <td>
                        <button class="status-badge {{ $item['status'] === 'active' ? 'active' : 'inactive' }}" onclick="toggleStatus(this)">
                            {{ $item['status'] }}
                        </button>
                    </td>
                    <td class="actions">
                        <a href="{{ route('inventories.edit', $item['id']) }}">
                            <i class="fa fa-pencil" aria-hidden="true"></i>
                        </a>
                        <a href="{{ route('inventories.show', $item['id']) }}" title="View Details">
                            <i class="fa-solid fa-circle-info"></i>
                        </a>
                    </td>
                </tr>
                @endforeach
            @else
                <tr>
                    <td colspan="8" style="text-align: center;">No inventory items found.</td>
                </tr>
            @endif
        </tbody>
    </table>

    <div class="pagination-container" style="margin-top: 20px; display: flex; justify-content: flex-end;">
        {{ $inventories->links('pagination::default') }}
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="delete-modal">
        <div class="modal-content">
            <p>Are you sure you want to delete the selected items?</p>
            <div class="modal-actions">
                <button class="btn cancel-btn" onclick="closeDeleteModal()">Cancel</button>
                <button class="btn confirm-delete-btn" onclick="confirmDelete()">Delete</button>
            </div>
        </div>
    </div>

    {{-- ✅ ADD: The entire import modal structure at the end of the container --}}
    <div id="importModal" class="import-modal">
        <div class="import-modal-content">
            <div class="import-modal-header">
                <h2>Import Inventory Items</h2>
                <span id="closeImportModalBtn" class="import-modal-close">&times;</span>
            </div>
            
            <div id="import-feedback" class="import-feedback" style="display:none;"></div>

            <!-- Step 1: Upload File -->
            <div id="step1" class="import-step active">
                <h4>Step 1: Upload Your File</h4>
                <div class="file-upload-area">
                    <p>Upload your .csv file</p>
                    {{--<input type="file" id="importFile" name="import_file" accept=".xlsx, .csv" style="display: none;">--}}
                    {{-- ✅ FIX: Change the 'accept' attribute to only allow .csv --}}
                    <input type="file" id="importFile" name="import_file" accept=".csv" style="display: none;">
                    <button class="btn btn-primary choose-file" onclick="document.getElementById('importFile').click();">Choose File</button>
                </div>
                <p class="template-download-link">
                    {{--<a href="{{ asset('templates/inventory_template.xlsx') }}" download>Download template</a> to see the preferred format.--}}
                    {{-- ✅ FIX: Point the download link to the new .csv template --}}
                    <a href="{{ asset('templates/inventory_template.csv') }}" download>Download template</a> to see the preferred format.
                </p>
                <div class="import-actions">
                    <button id="nextStepBtn" class="btn btn-primary" disabled>Next: Map Columns &rarr;</button>
                </div>
            </div>

            <!-- Step 2: Map Columns -->
            <div id="step2" class="import-step">
                <h4>Step 2: Map Your Columns</h4>
                <p>Match the columns from your file to the required fields in our system. <span class="required-field-note">* required</span></p>
                <form id="mappingForm">
                    <table class="column-mapper" id="mappingTable">
                        <thead>
                            <tr>
                                <th>System Field</th>
                                <th>Your File's Column</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Rows will be generated by JavaScript -->
                        </tbody>
                    </table>
                </form>
                <div class="import-actions">
                    <button id="backToStep1Btn" class="btn btn-secondary">&larr; Back</button>
                    <button id="previewBtn" class="btn btn-primary">Preview Data &rarr;</button>
                </div>
            </div>

            <!-- Step 3: Preview and Confirm -->
            <div id="step3" class="import-step">
                <h4>Step 3: Preview and Confirm</h4>
                <p>Review the first 5 rows of data. If it looks correct, start the import.</p>
                <div id="previewArea">
                    <table class="preview-table" id="previewTable">
                        <!-- Preview content will be generated by JavaScript -->
                    </table>
                </div>
                <div class="import-actions">
                    <button id="backToStep2Btn" class="btn btn-secondary">&larr; Back</button>
                    <button id="startImportBtn" class="btn btn-primary">Start Import</button>
                </div>
            </div>
        </div>
    </div>

</div>

@endsection


@push('scripts')

<script>

document.addEventListener('DOMContentLoaded', () => {

    // ===================================================================
    // === EXISTING SCRIPTS (Dropdowns, Delete, Filter, Export, Status) ===
    // ===================================================================

    // --- Dropdown Toggle ---
    document.querySelectorAll('.dropdown .btn').forEach(button => {
        button.addEventListener('click', function (e) {
            e.stopPropagation();
            const currentMenu = this.nextElementSibling;
            // Close all other dropdowns
            document.querySelectorAll('.dropdown-menu').forEach(menu => {
                if (menu !== currentMenu) {
                    menu.classList.remove('show');
                }
            });
            currentMenu.classList.toggle('show');
        });
    });

    // --- Close Dropdowns on Outside Click ---
    document.addEventListener('click', () => {
        document.querySelectorAll('.dropdown-menu').forEach(menu => menu.classList.remove('show'));
    });

    // --- Delete Modal Logic ---
    const deleteBtn = document.querySelector('.delete-btn');
    const deleteModal = document.getElementById('deleteModal');
    if (deleteBtn) {
        deleteBtn.addEventListener('click', () => {
            const selectedCheckboxes = document.querySelectorAll('.checkbox:checked');
            if (selectedCheckboxes.length === 0) {
                alert('No items selected.');
                return;
            }
            deleteModal.classList.add('show-modal');
        });
    }

    window.closeDeleteModal = function() {
        deleteModal.classList.remove('show-modal');
    }

    window.confirmDelete = function() {
        const selectedCheckboxes = document.querySelectorAll('.checkbox:checked');
        if (selectedCheckboxes.length === 0) {
            alert('No items selected.');
            return;
        }
        const ids = Array.from(selectedCheckboxes).map(cb => cb.value);
        const form = document.getElementById('deleteForm');
        form.innerHTML = ''; // Clear previous inputs
        form.innerHTML += `@csrf @method('DELETE')`;
        ids.forEach(id => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'ids[]';
            input.value = id;
            form.appendChild(input);
        });
        form.submit();
    }

    // --- Category Filtering ---
    const filterLinks = document.querySelectorAll('.filter-toggle + .dropdown-menu a');
    filterLinks.forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const selectedCategory = e.target.getAttribute('data-category');
            const rows = document.querySelectorAll('.inventory-table tbody tr');
            rows.forEach(row => {
                const rowCategory = row.getAttribute('data-category');
                row.style.display = (selectedCategory === 'All' || rowCategory === selectedCategory) ? '' : 'none';
            });
        });
    });

    // --- CSV Export Logic ---
    const exportLinks = document.querySelectorAll('.export-toggle + .dropdown-menu a');
    exportLinks.forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const action = e.target.textContent.trim();
            if (action === 'Export All Records') exportTableToCSV('all');
            else if (action === 'Export Filtered Records') exportTableToCSV('filtered');
            else if (action === 'Export Selected Records') exportTableToCSV('selected');
        });
    });

    function exportTableToCSV(type) {
        const rows = document.querySelectorAll('.inventory-table tbody tr');
        let csv = 'Item Code,Name,Category,Stock,Status\n';
        rows.forEach(row => {
            if ((type === 'all') || (type === 'filtered' && row.style.display !== 'none') || (type === 'selected' && row.querySelector('.checkbox')?.checked)) {
                const cells = row.querySelectorAll('td');
                csv += [
                    `"${cells[1].textContent.trim()}"`,
                    `"${cells[3].textContent.trim().replace(/(\r\n|\n|\r)/gm, " ")}"`, // Clean up name field
                    `"${cells[4].textContent.trim()}"`,
                    `"${cells[5].textContent.trim()}"`,
                    `"${cells[6].textContent.trim()}"`
                ].join(',') + '\n';
            }
        });
        downloadCSV(csv, 'inventory_export.csv');
    }

    function downloadCSV(csv, filename) {
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = filename;
        link.style.display = 'none';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }

    // --- Status Toggle ---
    window.toggleStatus = function(button) {
        const itemId = button.dataset.id;
        const currentStatus = button.textContent.trim();
        const newStatus = currentStatus === 'active' ? 'inactive' : 'active';

        button.textContent = newStatus;
        button.classList.toggle('active');
        button.classList.toggle('inactive');

        fetch("{{ route('inventories.updateStatus') }}", {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: JSON.stringify({ id: itemId, status: newStatus })
        }).then(res => res.json()).then(data => {
            if (!data.success) alert('Failed to update status');
        }).catch(() => alert('Server error. Try again.'));
    }

    // ===================================
    // === ✅ NEW IMPORT MODAL SCRIPTS ===
    // ===================================

    const importModal = document.getElementById('importModal');
    const openImportBtn = document.getElementById('openImportModalBtn');
    const closeImportBtn = document.getElementById('closeImportModalBtn');
    
    const steps = {
        step1: document.getElementById('step1'),
        step2: document.getElementById('step2'),
        step3: document.getElementById('step3'),
    };

    const fileInput = document.getElementById('importFile');
    const nextStepBtn = document.getElementById('nextStepBtn');
    const backToStep1Btn = document.getElementById('backToStep1Btn');
    const previewBtn = document.getElementById('previewBtn');
    const backToStep2Btn = document.getElementById('backToStep2Btn');
    const startImportBtn = document.getElementById('startImportBtn');
    const mappingTableBody = document.querySelector('#mappingTable tbody');
    const feedbackDiv = document.getElementById('import-feedback');

    let uploadedFilePath = null;
    let fileHeaders = [];
    let columnMapping = {};

    // const systemFields = [
    //     { key: 'item_code', label: 'Item Code', required: true },
    //     { key: 'name', label: 'Name', required: true },
    //     { key: 'category', label: 'Category', required: false },
    //     { key: 'price', label: 'Price', required: false },
    //     { key: 'tax', label: 'Tax (%)', required: false },
    //     { key: 'description', label: 'Description', required: false },
    // ];

     // ✅ MODIFIED: Update this array to match the new database schema.
    const systemFields = [
        { key: 'item_code',       label: 'Item Code',        required: true },
        { key: 'name',            label: 'Name',             required: true },
        { key: 'retail_price',    label: 'Retail Price',     required: true },
        { key: 'wholesale_price', label: 'Wholesale Price',  required: false },
        { key: 'cost',            label: 'Cost',             required: false },
        { key: 'category',        label: 'Category',         required: false },
        { key: 'tax',             label: 'Tax (%)',          required: false },
        { key: 'description',     label: 'Description',      required: false },
    ];
    
    // --- Modal Controls ---
    if (openImportBtn) {
        openImportBtn.addEventListener('click', () => importModal.classList.add('show'));
    }
    if (closeImportBtn) {
        closeImportBtn.addEventListener('click', () => importModal.classList.remove('show'));
    }
    window.addEventListener('click', (e) => {
        if (e.target === importModal) importModal.classList.remove('show');
    });

    // --- Navigation ---
    const goToStep = (step) => {
        Object.values(steps).forEach(s => s.classList.remove('active'));
        steps[step].classList.add('active');
    };

    nextStepBtn.addEventListener('click', () => goToStep('step2'));
    backToStep1Btn.addEventListener('click', () => goToStep('step1'));
    previewBtn.addEventListener('click', () => {
        if (validateMapping()) {
            generatePreview();
            goToStep('step3');
        }
    });
    backToStep2Btn.addEventListener('click', () => goToStep('step2'));

    // --- Step 1: File Upload ---
    fileInput.addEventListener('change', handleFileUpload);

    function handleFileUpload() {
        if (fileInput.files.length === 0) return;
        
        const formData = new FormData();
        //formData.append('import_file', fileInput.files[0]);
         // ✅ NEW CODE: Change 'import_file' to 'file' to match the controller's validation
        formData.append('file', fileInput.files[0]);

        showFeedback('Uploading and reading file...', 'info');

        fetch("{{ route('inventories.import.upload') }}", {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.error) {
                showFeedback(data.error, 'error');
                nextStepBtn.disabled = true;
                return;
            }
            hideFeedback();
            // uploadedFilePath = data.filePath;
            // ✅ FIX: The controller will return 'file_path', so we use that here.
            uploadedFilePath = data.file_path; 
            fileHeaders = data.headers;
            populateMappingTable();
            nextStepBtn.disabled = false;
        })
        .catch(err => {
            showFeedback('An unexpected error occurred.', 'error');
            nextStepBtn.disabled = true;
        });
    }

    // --- Step 2: Column Mapping ---
    function populateMappingTable() {
        mappingTableBody.innerHTML = '';
        systemFields.forEach(field => {
            const row = document.createElement('tr');
            const requiredClass = field.required ? 'required-field' : '';
            const options = fileHeaders.map(header => `<option value="${header}">${header}</option>`).join('');
            row.innerHTML = `
                <td class="${requiredClass}">${field.label}</td>
                <td>
                    <select name="${field.key}" data-system-field="${field.key}">
                        <option value="">-- Don't Import --</option>
                        ${options}
                    </select>
                </td>
            `;
            mappingTableBody.appendChild(row);
        });
    }

    function validateMapping() {
        columnMapping = {};
        const selects = mappingTableBody.querySelectorAll('select');
        let isValid = true;
        for (const select of selects) {
            const systemField = select.dataset.systemField;
            const isRequired = systemFields.find(f => f.key === systemField).required;
            if (select.value) {
                columnMapping[systemField] = select.value;
            } else if (isRequired) {
                alert(`Mapping for "${systemFields.find(f => f.key === systemField).label}" is required.`);
                isValid = false;
                break;
            }
        }
        return isValid;
    }
    
    // --- Step 3: Preview & Final Import ---
    function generatePreview() {
        const previewTable = document.getElementById('previewTable');
        let headers = '<thead><tr>';
        Object.keys(columnMapping).forEach(key => {
            headers += `<th>${systemFields.find(f => f.key === key).label}</th>`;
        });
        headers += '</tr></thead>';
        previewTable.innerHTML = headers + '<tbody><tr><td colspan="100%" style="text-align:center; padding: 20px; color: #555;">Preview of first 5 rows will be processed on the server. Click "Start Import" to proceed.</td></tr></tbody>';
    }

    startImportBtn.addEventListener('click', () => {
        startImportBtn.disabled = true;
        startImportBtn.textContent = 'Importing...';
        fetch("{{ route('inventories.import.process') }}", {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: JSON.stringify({ file_path: uploadedFilePath, mapping: columnMapping })
        })
        .then(res => res.json())
        .then(data => {
            if (data.error) {
                showFeedback(data.error, 'error', true);
            } else {
                showFeedback(data.message, 'success', true);
            }
            setTimeout(() => {
                startImportBtn.disabled = false;
                startImportBtn.textContent = 'Start Import';
                // Optional: close modal and reload page on success
                // if (!data.error) {
                //     importModal.classList.remove('show');
                //     window.location.reload();
                // }
            }, 5000);
        })
        .catch(err => {
            showFeedback('A server error occurred during processing.', 'error', true);
            startImportBtn.disabled = false;
            startImportBtn.textContent = 'Start Import';
        });
    });

    // --- Helper Functions ---
    function showFeedback(message, type, isFinal = false) {
        feedbackDiv.textContent = message;
        feedbackDiv.className = `import-feedback ${type}`;
        feedbackDiv.style.display = 'block';
        if(isFinal) {
            Object.values(steps).forEach(s => s.style.display = 'none');
        }
    }
    function hideFeedback() {
        feedbackDiv.style.display = 'none';
    }
});
</script>

@endpush
