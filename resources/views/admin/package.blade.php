@extends('layouts.admin') {{-- Use your super admin layout --}}

@push('styles')
    <link rel="stylesheet" href="{{ asset('admin/packages.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
@endpush

@section('content')
<div class="packages-container">
    <div class="packages-header">
        <h1>Subscription Plans</h1>
        <button class="btn btn-primary" id="addPackageBtn">
            <i class="fas fa-plus"></i> Add New Plan
        </button>
    </div>

    @if (session('success'))
        <div class="alert alert-success" role="alert">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            Please check the form for errors. The "Add Plan" modal has been reopened for you.
        </div>
    @endif

    @if($packages->isEmpty())
        <div class="no-packages-found">
            <p>No subscription plans have been created yet. Click 'Add New Plan' to get started.</p>
        </div>
    @else
        <div class="packages-grid">
            @foreach($packages as $package)
                <div class="package-card view-plan-details" data-id="{{ $package->id }}">
                    <div class="card-header">
                        <h3>{{ $package->name }}</h3>
                        <span class="package-type">{{ ucfirst($package->type) }}</span>
                    </div>
                    <div class="card-price">
                        <sup>{{ $package->currency }}</sup>{{ number_format($package->price, 2) }}
                    </div>
                    {{-- ✅ NEW: Description section --}}
                    @if($package->description)
                    <div class="card-description">
                        <p>{{ $package->description }}</p>
                    </div>
                    @endif
                    <div class="card-features">
                        <h4>Included Permissions:</h4>
                        <ul>
                            <li><i class="fas fa-check-circle"></i> Dashboard & Settings (Default)</li>
                            @forelse($package->permissions as $permission)
                                <li><i class="fas fa-check-circle"></i> {{ ucfirst(str_replace('-', ' ', $permission)) }}</li>
                            @empty
                                <li><i class="fas fa-times-circle"></i> No additional permissions</li>
                            @endforelse
                        </ul>
                        <div class="role-admin-info">
                            <i class="fas fa-users-cog"></i>
                            <span>
                                Role Admins: <strong>{{ str_replace('_', ' ', $package->rolebased_admin_limit) }}</strong>
                            </span>
                        </div>
                    </div>
                    <div class="card-actions">
                        <button class="btn btn-primary btn-edit" data-id="{{ $package->id }}">
                            <i class="fas fa-pencil-alt"></i> Edit Plan
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

{{-- MODALS SECTION --}}
@include('partials._plan-details-modal') {{-- ✅ Include the partial for viewing details --}}



<!-- Add Package Modal -->
<div class="modal-overlay @if($errors->any()) active @endif" id="addModal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Add New Subscription Plan</h2>
            <button class="close-modal">&times;</button>
        </div>
        <form action="{{ route('admin.packages.store') }}" method="POST">
            @csrf
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label for="add-name">Plan Name</label>
                        <input type="text" name="name" id="add-name" value="{{ old('name') }}" required>
                        @error('name') <small class="error-text">{{ $message }}</small> @enderror
                    </div>
                    <div class="form-group">
                        <label for="add-type">Plan Type</label>
                        <select name="type" id="add-type" required>
                            <option value="monthly" @if(old('type') == 'monthly') selected @endif>Monthly</option>
                            <option value="annual" @if(old('type') == 'annual') selected @endif>Annual</option>
                            <option value="lifetime" @if(old('type') == 'lifetime') selected @endif>Lifetime</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="add-price">Price</label>
                        <input type="number" name="price" id="add-price" step="0.01" min="0" value="{{ old('price') }}" required>
                        @error('price') <small class="error-text">{{ $message }}</small> @enderror
                    </div>
                    <div class="form-group">
                        <label for="add-currency">Currency</label>
                        <select name="currency" id="add-currency" required>
                            @foreach($currencies as $code => $name)
                            <option value="{{ $code }}" @if(old('currency', 'USD') == $code) selected @endif>{{ $code }} - {{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="add-description">Description (Optional)</label>
                    <textarea name="description" id="add-description" rows="3">{{ old('description') }}</textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="add-rolebased_admin_limit">Role-Based Admin Limit</label>
                        <select name="rolebased_admin_limit" id="add-rolebased_admin_limit" required>
                            @foreach($roleLimits as $limit)
                            <option value="{{ $limit }}" @if(old('rolebased_admin_limit') == $limit) selected @endif>{{ ucfirst(str_replace('_', ' ', $limit)) }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- ✅ ADD THIS NEW FIELD --}}
                    <div class="form-group">
                        <label for="add-save_percentage">Save Percentage (Optional)</label>
                        <input type="number" name="save_percentage" id="add-save_percentage" min="1" max="99" value="{{ old('save_percentage') }}" placeholder="e.g., 20 for 20%">
                        @error('save_percentage') <small class="error-text">{{ $message }}</small> @enderror
                    </div>
                </div>

                <div class="form-group">
                    <label>Access Permissions</label>
                    <p class="permissions-note">Dashboard & Settings are included by default.</p>
                    <div class="permissions-grid">
                        @foreach($permissionsList as $permission)
                        <label class="checkbox-label">
                            <input type="checkbox" name="permissions[]" value="{{ $permission }}" @if(is_array(old('permissions')) && in_array($permission, old('permissions'))) checked @endif>
                            <span>{{ ucfirst(str_replace('-', ' ', $permission)) }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary close-modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Plan</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Package Modal -->
<div class="modal-overlay" id="editModal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Edit Subscription Plan</h2>
            <button class="close-modal">&times;</button>
        </div>
        <form id="editPackageForm" method="POST">
            @csrf
            @method('PUT')
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group"><label for="edit-name">Plan Name</label><input type="text" name="name" id="edit-name" required></div>
                    <div class="form-group"><label for="edit-type">Plan Type</label><select name="type" id="edit-type" required><option value="monthly">Monthly</option><option value="annual">Annual</option><option value="lifetime">Lifetime</option></select></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label for="edit-price">Price</label><input type="number" name="price" id="edit-price" step="0.01" min="0" required></div>
                    <div class="form-group"><label for="edit-currency">Currency</label><select name="currency" id="edit-currency" required>@foreach($currencies as $code => $name)<option value="{{ $code }}">{{ $code }} - {{ $name }}</option>@endforeach</select></div>
                </div>
                <div class="form-group"><label for="edit-description">Description (Optional)</label><textarea name="description" id="edit-description" rows="3"></textarea></div>
                <div class="form-row">
                    <div class="form-group"><label for="edit-rolebased_admin_limit">Role-Based Admin Limit</label><select name="rolebased_admin_limit" id="edit-rolebased_admin_limit" required>@foreach($roleLimits as $limit)<option value="{{ $limit }}">{{ ucfirst(str_replace('_', ' ', $limit)) }}</option>@endforeach</select>
                    </div>
                    {{-- ✅ ADD THIS NEW FIELD --}}
                    <div class="form-group">
                        <label for="edit-save_percentage">Save Percentage (Optional)</label>
                        <input type="number" name="save_percentage" id="edit-save_percentage" min="1" max="99" placeholder="e.g., 20 for 20%">
                    </div>          
                </div>
                <div class="form-group"><label>Access Permissions</label><p class="permissions-note">Dashboard & Settings are included by default.</p><div class="permissions-grid" id="edit-permissions-grid">@foreach($permissionsList as $permission)<label class="checkbox-label"><input type="checkbox" name="permissions[]" value="{{ $permission }}"><span>{{ ucfirst(str_replace('-', ' ', $permission)) }}</span></label>@endforeach</div></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary close-modal">Cancel</button><button type="submit" class="btn btn-primary">Save Changes</button></div>
        </form>
    </div>
</div>
@endsection

@push('scripts')

<script>
document.addEventListener('DOMContentLoaded', function () {
    const addModal = document.getElementById('addModal');
    const editModal = document.getElementById('editModal');
    const viewModal = document.getElementById('planDetailsModal');
    
    // Include ALL modals in the array for universal closing logic
    const modals = [addModal, editModal, viewModal];

    // --- Modal Opening Logic ---
    document.getElementById('addPackageBtn').addEventListener('click', () => {
        addModal.classList.add('active');
    });

    document.querySelectorAll('.btn-edit').forEach(button => {
        button.addEventListener('click', async function (event) {
            event.stopPropagation(); // Prevent the card's click event from firing
            const packageId = this.dataset.id;
            try {
                const response = await fetch(`/admin/packages/${packageId}/json`);
                if (!response.ok) throw new Error('Network response was not ok.');
                const data = await response.json();
                populateEditForm(data); // This function will now be defined
                editModal.classList.add('active');
            } catch (error) {
                console.error('Fetch error:', error);
                alert('Could not fetch package details for editing.');
            }
        });
    });

    document.querySelectorAll('.view-plan-details').forEach(card => {
        card.addEventListener('click', async function() {
            const packageId = this.dataset.id;
            try {
                const response = await fetch(`/admin/packages/${packageId}/json`);
                if (!response.ok) throw new Error('Network response was not ok.');
                const data = await response.json();
                populateViewModal(data);
                viewModal.classList.add('active');
            } catch (error) {
                console.error('Fetch error:', error);
                alert('Could not fetch package details for viewing.');
            }
        });
    });
    
    // --- Universal Modal Closing Logic ---
    modals.forEach(modal => {
        if (!modal) return;
        modal.querySelectorAll('.close-modal, .plan-modal-close').forEach(closer => {
            closer.addEventListener('click', () => modal.classList.remove('active'));
        });
        modal.addEventListener('click', function(event) {
            if (event.target === this) {
                this.classList.remove('active');
            }
        });
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === "Escape") {
            modals.forEach(modal => {
                if(modal) modal.classList.remove('active');
            });
        }
    });

    // --- Data Population Functions ---

    /**
     * ✅ THE FIX: This function was missing from your active script.
     * It populates the Edit Modal with data fetched from the server.
     */
    function populateEditForm(data) {
        const form = document.getElementById('editPackageForm');
        form.action = `/admin/packages/${data.id}`;
        form.querySelector('#edit-name').value = data.name;
        form.querySelector('#edit-description').value = data.description;
        form.querySelector('#edit-price').value = data.price;
        form.querySelector('#edit-currency').value = data.currency;
        form.querySelector('#edit-type').value = data.type;
        form.querySelector('#edit-rolebased_admin_limit').value = data.rolebased_admin_limit;
        form.querySelector('#edit-save_percentage').value = data.save_percentage; // ✅ Add this line
        
        // Reset all permission checkboxes first
        form.querySelectorAll('#edit-permissions-grid input[type="checkbox"]').forEach(c => c.checked = false);
        
        // Check the ones that belong to this package
        if (data.permissions && Array.isArray(data.permissions)) {
            data.permissions.forEach(p => {
                const cb = form.querySelector(`#edit-permissions-grid input[value="${p}"]`);
                if (cb) cb.checked = true;
            });
        }
    }

    /**
     * Populates the View Modal with data.
     */
    function populateViewModal(data) {
        document.getElementById('modalPlanName').textContent = data.name;
        document.getElementById('modalPlanPrice').innerHTML = `${data.currency} ${parseFloat(data.price).toFixed(2)}`;
        document.getElementById('modalPlanType').textContent = data.type.charAt(0).toUpperCase() + data.type.slice(1);
        document.getElementById('modalPlanAdminLimit').textContent = data.rolebased_admin_limit.replace(/_/g, ' ');

        const descBlock = document.getElementById('modalPlanDescriptionBlock');
        const descP = document.getElementById('modalPlanDescription');
        if (data.description && descBlock && descP) {
            descP.textContent = data.description;
            descBlock.style.display = 'block';
        } else if (descBlock) {
            descBlock.style.display = 'none';
        }
        
        let permissionsHtml = `<li><i class="fas fa-check-circle"></i> Dashboard & Settings (Default)</li>`;
        if (data.permissions && Array.isArray(data.permissions)) {
            data.permissions.forEach(p => {
                const formatted = p.replace(/-/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
                permissionsHtml += `<li><i class="fas fa-check-circle"></i> ${formatted}</li>`;
            });
        }
        document.getElementById('modalPlanPermissionsList').innerHTML = permissionsHtml;
    }
    
    // Auto-remove success alert after 5 seconds
    const successAlert = document.querySelector('.alert-success');
    if(successAlert) {
        setTimeout(() => {
            successAlert.style.display = 'none';
        }, 5000);
    }
});
</script>

@endpush