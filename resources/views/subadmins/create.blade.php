@extends('layouts.app')
@php 
    use Illuminate\Support\Str; 
    $tenantName = auth()->user()?->name ?? '';
    $tenantSlug = strtolower(Str::slug($tenantName)); // tenantx
@endphp

@push('styles')
<link rel="stylesheet" href="{{ asset('css/subadmin.css') }}">
@endpush

@section('content')
<div class="container">
    <div class="header-row">
        <h3>{{ isset($subadmin) ? 'Edit Subadmins with Access Permissions' : 'Create Subadmins with Access Permissions' }}</h3>
    </div>

    
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-error">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif


    @php
        $tenantName = auth()->user()?->name ?? '';
        $emailExample = 'admin@' . strtolower(Str::slug($tenantName)) . '.com';
    @endphp

    
    {{-- This is the NEW, corrected HTML structure inside the form --}}
    <form method="POST" class="subadmin-form" action="{{ isset($subadmin) ? route('subadmins.update', $subadmin->id) : route('subadmins.store') }}">
        @csrf
        @if(isset($subadmin))
            @method('PUT')
        @endif

        {{-- Column 1: User Details --}}
        <div class="form-column">
            <h4 class="form-section-header">User Credentials</h4>

            <div>
                {{--<label for="name">Full Name</label>--}}
                <input type="text" id="name" name="name" placeholder="Username: Subadmin1 {{ $tenantName }}" required value="{{ old('name', $subadmin->name ?? '') }}">
                <small>Name must include: <strong>{{ $tenantName }}</strong></small>
            </div>

            <div>
                {{--<label for="email">Email Address</label>--}}
                <input type="email" id="email" name="email" placeholder="Email: subadmin1{{ $tenantSlug }}@ex.com" required value="{{ old('email', $subadmin->email ?? '') }}">
                <small>Email must include: <strong>{{ $tenantSlug }}</strong></small>
            </div>

            @if(isset($subadmin))
                <div id="password-toggle-wrapper">
                    <label class="checkbox-label">
                        <input type="checkbox" id="change-password-toggle">
                        <span>Change Password</span>
                    </label>
                </div>
                <div id="password-fields" style="display: none;">
                    {{--<label for="password">New Password</label>--}}
                    <input type="password" id="password" name="password" placeholder="New Password">
                    {{--<label for="password_confirmation">Confirm New Password</label>--}}
                    <input type="password" id="password_confirmation" name="password_confirmation" placeholder="Confirm New Password">
                </div>
            @else
                <div>
                    {{--<label for="password">Password</label>--}}
                    <input type="password" id="password" name="password" placeholder="Password" required>
                </div>
                <div>
                    {{--<label for="password_confirmation">Confirm Password</label>--}}
                    <input type="password" id="password_confirmation" name="password_confirmation" placeholder="Confirm Password" required>
                </div>
            @endif
        </div>

        {{-- Column 2: Permissions --}}
        <?php /* <div class="form-column">
            <h4 class="form-section-header">Access Permissions</h4>
            <div class="checkbox-group">
                @php $existing = $subadmin->permissions ?? []; @endphp
                @foreach(['billing','inventory','supplier','stock-track','transactions','customers','accounts','purchase','expense','reports','bank'] as $perm)
                    <label class="checkbox-label">
                        <input type="checkbox" name="permissions[]" value="{{ $perm }}" {{ in_array($perm, old('permissions', $existing)) ? 'checked' : '' }}>
                        <span>{{ ucfirst(str_replace('-', ' ', $perm)) }}</span>
                    </label>
                @endforeach
            </div>
        </div>
        */ ?>
        <div class="form-column">
            <h4 class="form-section-header">Access Permissions</h4>
            <div class="checkbox-group">
                @php 
                    $existing = $subadmin->permissions ?? []; 
                    $allPermissions = ['cashier', 'billing', 'purchase', 'inventory', 'supplier', 'stock-track', 'transactions', 'customers', 'accounts', 'expense', 'reports', 'bank'];
                @endphp
                
                {{-- ✅ MODIFIED: Loop through all permissions including cashier --}}
                @foreach($allPermissions as $perm)
                    <label class="checkbox-label">
                        <input type="checkbox" name="permissions[]" value="{{ $perm }}" class="permission-checkbox" data-permission="{{ $perm }}"
                            {{ in_array($perm, old('permissions', $existing)) ? 'checked' : '' }}>
                        <span>{{ ucfirst(str_replace('-', ' ', $perm)) }}</span>
                    </label>
                @endforeach
            </div>
            {{-- ✅ NEW: Information message for cashier role --}}
            <div id="cashier-info" class="permission-info">
                Only Sales (Billing) and Purchase creation/viewing permissions are granted. All other permissions are denied.
            </div>
        </div>

        {{-- Full-width Submit Button --}}
        <div class="form-section-full">
            <button type="submit" class="btn btn-primary">
                {{ isset($subadmin) ? 'Update' : 'Create' }} Subadmin
            </button>
        </div>
    </form>


</div>
@endsection
@push('scripts')
<script>
    setTimeout(() => {
        document.querySelectorAll('.alert').forEach(el => el.remove());
    }, 10000);

    document.addEventListener('DOMContentLoaded', function () {
        const toggle = document.getElementById('change-password-toggle');
        const fields = document.getElementById('password-fields');

        if (toggle) {
            toggle.addEventListener('change', function () {
                fields.style.display = this.checked ? 'block' : 'none';

                // Set required attribute only when shown
                fields.querySelectorAll('input').forEach(input => {
                    input.required = this.checked;
                });
            });
        }
    });

    // ✅ START: NEW SCRIPT FOR CASHIER PERMISSION LOGIC
    document.addEventListener('DOMContentLoaded', function () {
        const cashierCheckbox = document.querySelector('input[data-permission="cashier"]');
        const allCheckboxes = document.querySelectorAll('.permission-checkbox');
        const cashierInfoBox = document.getElementById('cashier-info');

        function handleCashierChange() {
            const isCashier = cashierCheckbox.checked;
            
            cashierInfoBox.style.display = isCashier ? 'block' : 'none';

            allCheckboxes.forEach(checkbox => {
                const permission = checkbox.dataset.permission;
                const label = checkbox.closest('.checkbox-label');

                if (permission !== 'cashier') {
                    if (isCashier) {
                        // When cashier is checked, disable others but check billing/purchase
                        checkbox.disabled = true;
                        checkbox.checked = (permission === 'billing' || permission === 'purchase');
                        label.classList.add('disabled');
                    } else {
                        // When cashier is unchecked, enable all
                        checkbox.disabled = false;
                        label.classList.remove('disabled');
                    }
                }
            });
        }

        if (cashierCheckbox) {
            // Run on page load to set the initial state
            handleCashierChange(); 
            // Add event listener for changes
            cashierCheckbox.addEventListener('change', handleCashierChange);
        }
    });
    // ✅ END: NEW SCRIPT
</script>
@endpush


