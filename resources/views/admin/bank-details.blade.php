@extends('layouts.admin') {{-- Or your super admin layout --}}

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/account-summary.css') }}"> {{-- For modal and button styles --}}
    <link rel="stylesheet" href="{{ asset('admin/bank-details.css') }}">
@endpush

@section('content')
<div class="content">
    <div class="section-header">
        <h2 class="section-title">Manage Bank Accounts</h2>
        <button class="btn btn-primary" onclick="openAddModal()">+ Add New Account</button>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bank-cards-grid">
        @forelse($bankDetails as $account)
            <div class="bank-detail-card">
                <div class="card-header">
                    <div class="bank-name">{{ $account->bank_name }}</div>
                    <div class="status {{ $account->is_active ? 'active' : 'inactive' }}">
                        {{ $account->is_active ? 'Active' : 'Inactive' }}
                    </div>
                </div>
                <div class="card-body">
                    <div class="detail-item"><strong>Account:</strong> <span>{{ $account->account_name }}</span></div>
                    <div class="detail-item"><strong>Number:</strong> <span>{{ $account->account_number }}</span></div>
                    <div class="detail-item"><strong>Branch:</strong> <span>{{ $account->branch_name }}</span></div>
                    @if($account->swift_code)
                    <div class="detail-item"><strong>SWIFT:</strong> <span>{{ $account->swift_code }}</span></div>
                    @endif
                </div>
                <div class="card-footer">
                    <button class="card-footer-btn" onclick='openEditModal(@json($account))'>Edit</button>
                    <form action="{{ route('admin.bank-details.destroy', $account->id) }}" method="POST" onsubmit="return confirm('Are you sure?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="card-footer-btn delete">Delete</button>
                    </form>
                </div>
            </div>
        @empty
            <p>No bank accounts have been added yet.</p>
        @endforelse
    </div>
</div>

<div class="modal" id="bankDetailModal">
    <div class="modal-content">
        <span class="close" onclick="closeModal()">&times;</span>
        <h2 id="modalTitle">Add New Bank Account</h2>
        <form id="bankDetailForm" method="POST">
            @csrf
            <input type="hidden" name="_method" id="formMethod" value="POST">

            <div class="form-group">
                <label for="bank_name">Bank Name</label>
                <input type="text" class="form-control" id="bank_name" name="bank_name" required>
            </div>
            <div class="form-group">
                <label for="account_name">Account Holder Name</label>
                <input type="text" class="form-control" id="account_name" name="account_name" required>
            </div>
            <div class="form-group">
                <label for="account_number">Account Number</label>
                <input type="text" class="form-control" id="account_number" name="account_number" required>
            </div>
            <div class="form-group">
                <label for="branch_name">Branch Name</label>
                <input type="text" class="form-control" id="branch_name" name="branch_name" required>
            </div>
            <div class="form-group">
                <label for="swift_code">SWIFT/BIC Code (Optional)</label>
                <input type="text" class="form-control" id="swift_code" name="swift_code">
            </div>
             <div class="form-group">
                <label>
                    <input type="checkbox" id="is_active" name="is_active" value="1" checked>
                    Set as Active
                </label>
            </div>
            <button type="submit" class="btn btn-primary">Save Account</button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const modal = document.getElementById('bankDetailModal');
    const form = document.getElementById('bankDetailForm');
    const modalTitle = document.getElementById('modalTitle');
    const formMethod = document.getElementById('formMethod');

    function closeModal() {
        modal.style.display = 'none';
    }

    function openAddModal() {
        form.reset();
        form.action = '{{ route("admin.bank-details.store") }}';
        modalTitle.textContent = 'Add New Bank Account';
        formMethod.value = 'POST';
        document.getElementById('is_active').checked = true;
        modal.style.display = 'block';
    }

    function openEditModal(account) {
        form.reset();
        form.action = `/admin/bank-details/${account.id}`;
        modalTitle.textContent = 'Edit Bank Account';
        formMethod.value = 'PUT';

        document.getElementById('bank_name').value = account.bank_name;
        document.getElementById('account_name').value = account.account_name;
        document.getElementById('account_number').value = account.account_number;
        document.getElementById('branch_name').value = account.branch_name;
        document.getElementById('swift_code').value = account.swift_code || '';
        document.getElementById('is_active').checked = account.is_active;
        
        modal.style.display = 'block';
    }

    window.onclick = function(event) {
        if (event.target == modal) {
            closeModal();
        }
    }
</script>
@endpush