@php
    use Illuminate\Support\Str;
@endphp

@extends('layouts.admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('admin/tenants.css') }}">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
@endpush

@section('content')
<div class="tenant-management-container">
    <h1 class="page-title">Tenant Management</h1>

    <div class="tenant-table-container">
        <h3 class="section-title">All Registered Tenants</h3>
 
        <table class="tenant-table">
            <thead>
                <tr>
                    <th>Tenant Name</th>
                    <th>Email</th>
                    <th>Current Plan</th>
                    <th>Status</th>
                    {{--<th>DB Usage</th>--}}
                    {{--<th>Created At</th>--}}
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                
                @foreach ($tenants as $tenant)
                <tr>
                    <td>{{ $tenant->name }}</td>
                    <td>{{ $tenant->email }}</td>
                    <td>
                        @if($tenant->package)
                            <span class="plan-badge">{{ $tenant->package->name }}</span>
                        @else
                            <span class="plan-badge none">No Plan</span>
                        @endif
                    </td>
                    <td>
                        <span class="badge {{ $tenant->status === 'active' ? 'active' : 'suspended' }}">
                            {{ ucfirst($tenant->status) }}
                        </span>
                    </td>
                    {{--<td>
                        {{ number_format($tenant->db_usage_gb, 4) }} GB /
                        {{ number_format($tenant->total_db_size_gb, 4) }} GB
                    </td>--}}
                    {{--<td>{{ $tenant->created_at->format('Y-m-d') }}</td>--}}
                    <td class="action-cell">
                        {{-- ✅ NEW: Plan Management Icon --}}
                        <button type="button" class="btn btn-icon btn-manage-plan" 
                                data-tenant-id="{{ $tenant->id }}" 
                                data-tenant-name="{{ $tenant->name }}" 
                                data-current-plan-name="{{ $tenant->package->name ?? 'None' }}"
                                title="Manage Plan">
                            <i class="fas fa-tasks"></i>
                        </button>

                        <form action="{{ route('admin.access-tenant') }}" method="POST" style="display:inline-block;">
                            @csrf
                            <input type="hidden" name="tenant_key" value="{{ $tenant->tenant_id }}">
                            <button type="submit" class="btn btn-view">Access</button>
                        </form>
                        {{--<a href="#" class="btn btn-manage">Manage</a>--}}
                        @if ($tenant->status === 'active')
                            <form action="{{ route('admin.suspend-tenant') }}" method="POST" style="display:inline-block;">
                                @csrf
                                <input type="hidden" name="tenant_id" value="{{ $tenant->tenant_id }}">
                                <button type="submit" class="btn btn-danger">Suspend</button>
                            </form>
                        @else
                            <form action="{{ route('admin.resume-tenant') }}" method="POST" style="display:inline-block;">
                                @csrf
                                <input type="hidden" name="tenant_id" value="{{ $tenant->tenant_id }}">
                                <button type="submit" class="btn btn-success">Resume</button>
                            </form>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- New Role Based Users Section --}}
    <div class="tenant-roles-table-container" style="margin-top: 40px;">
        <h3 class="section-title">Tenants Role-Based Users & Permissions</h3>

        <table class="tenant-roles-table">
            <thead>
                <tr>
                    <th>Tenant</th>
                    <th>User Name</th>
                    <th>User Email</th>
                    {{--<th>Role</th>--}}
                    <th>Permissions</th>
                </tr>
            </thead>
            <tbody>
                
                @foreach ($subadmins as $tenantId => $users)
                    @php
                        $tenantName = $tenants->firstWhere('tenant_id', $tenantId)->name ?? $tenantId;
                    @endphp
                    @foreach ($users as $user)
                    <tr>
                        <td>{{ $tenantName }}</td>
                        <td>{{ $user->name }}</td>
                        <td>{{ $user->email }}</td>
                        <td>{{ is_array($user->permissions) ? implode(', ', $user->permissions) : $user->permissions }}</td>
                    </tr>
                    @endforeach
                @endforeach

            </tbody>
        </table>
    </div>
</div>

{{-- ✅ NEW: Plan Management Modal --}}
<div id="plan-modal" class="plan-modal-overlay">
    <div class="plan-modal-content">
        <div class="plan-modal-header">
            <h3 id="plan-modal-title">Manage Plan for Tenant</h3>
            <button class="plan-modal-close">&times;</button>
        </div>
        <form id="plan-switch-form" method="POST">
            @csrf
            <div class="plan-modal-body">
                <div class="current-plan-info">
                    <strong>Current Plan:</strong>
                    <span id="current-plan-name-display" class="plan-badge"></span>
                </div>
                <div class="form-group">
                    <label for="new-package-select">Switch to New Plan</label>
                    <select name="new_package_id" id="new-package-select" required>
                        <option value="" disabled selected>Select a new package...</option>
                        @foreach($packages as $package)
                            <option value="{{ $package->id }}">{{ $package->name }} ({{ $package->currency }} {{ $package->price }})</option>
                        @endforeach
                    </select>
                </div>
                <p class="modal-note">
                    <i class="fas fa-info-circle"></i>
                    Switching the plan will reset the subscription start date. An invoice will be sent to the tenant's email.
                </p>
            </div>
            <div class="plan-modal-footer">
                <button type="button" class="btn btn-secondary plan-modal-close">Cancel</button>
                <button type="submit" class="btn btn-primary">Switch Plan</button>
            </div>
        </form>
    </div>
</div>

@endsection
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('plan-modal');
    if (!modal) return;

    const form = document.getElementById('plan-switch-form');
    const title = document.getElementById('plan-modal-title');
    const currentPlanDisplay = document.getElementById('current-plan-name-display');
    const packageSelect = document.getElementById('new-package-select');

    document.querySelectorAll('.btn-manage-plan').forEach(button => {
        button.addEventListener('click', function() {
            const tenantId = this.dataset.tenantId;
            const tenantName = this.dataset.tenantName;
            const currentPlanName = this.dataset.currentPlanName;

            // Set up the form action dynamically
            form.action = `/admin/tenants/${tenantId}/switch-plan`;
            
            // Populate modal with tenant data
            title.textContent = `Manage Plan for ${tenantName}`;
            currentPlanDisplay.textContent = currentPlanName;
            if (currentPlanName.toLowerCase() === 'none') {
                currentPlanDisplay.className = 'plan-badge none';
            } else {
                currentPlanDisplay.className = 'plan-badge';
            }
            
            // Reset the select dropdown
            packageSelect.value = '';

            // Open the modal
            modal.classList.add('active');
        });
    });

    // Close modal logic
    modal.querySelectorAll('.plan-modal-close').forEach(closer => {
        closer.addEventListener('click', () => modal.classList.remove('active'));
    });
    modal.addEventListener('click', function(event) {
        if (event.target === this) {
            modal.classList.remove('active');
        }
    });
});
</script>
@endpush