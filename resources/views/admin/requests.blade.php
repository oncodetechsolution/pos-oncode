@extends('layouts.admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('admin/requests.css') }}">
@endpush

@section('content')
<div class="admin-requests-container">
    <h1 class="page-title">Tenant Account Requests</h1>
     

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <!-- Pending Requests -->
    <div class="requests-table">
        <h3 class="section-title">Pending Requests</h3>
        <table>
            <thead>
                <tr>
                    <th>Tenant Name</th>
                    <th>Email</th>
                    <th>Requested At</th>
                    {{-- ✅ NEW COLUMN: Payment Status --}}
                    {{--<th>Payment Status</th>--}}
                    {{-- ✅ NEW COLUMN: Payment Slip --}}
                    <th>Payment Slip</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($requests->where('status', 'pending') as $req)
                    <tr>
                        <td>{{ $req->name }}</td>
                        <td>{{ $req->email }}</td>
                        <td>{{ $req->created_at->format('Y-m-d') }}</td>
                        {{-- ✅ NEW CELL: Display Payment Status with a badge --}}
                        {{--<td>
                            @if($req->payment_status === 'paid')
                                <span class="status-badge status-paid">Paid</span>
                            @elseif($req->payment_status === 'verification_pending')
                                <span class="status-badge status-pending">Verification Pending</span>
                            @else
                                <span class="status-badge status-none">N/A</span>
                            @endif
                        </td>--}}

                        {{-- ✅ NEW CELL: Display the secure link to the payment slip --}}
                        <td>
                            @if ($req->payment && $req->payment->payment_slip_path)
                                <a href="{{ route('admin.payment-slip.show', $req->payment) }}" 
                                   class="btn-view-slip" 
                                   target="_blank">
                                    <i class="fas fa-receipt"></i> View Slip
                                </a>
                            @else
                                {{-- Show a dash if no slip is available (e.g., for card payments) --}}
                                <span>—</span>
                            @endif
                        </td>
                        <td>
                            <form action="{{ route('admin.tenant-requests.approve', $req->id) }}" method="POST" style="display:inline;">
                                @csrf
                                <button type="submit" class="btn-approve">Approve</button>
                            </form>
                            <form action="{{ route('admin.tenant-requests.reject', $req->id) }}" method="POST" style="display:inline;">
                                @csrf
                                <button type="submit" class="btn-reject">Reject</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">No pending requests.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Rejected Requests -->
    <div class="requests-table">
        <h3 class="section-title">Rejected Requests</h3>
        <table>
            <thead>
                <tr>
                    <th>Tenant Name</th>
                    <th>Email</th>
                    <th>Rejected At</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($requests->where('status', 'rejected') as $rej)
                    <tr>
                        <td>{{ $rej->name }}</td>
                        <td>{{ $rej->email }}</td>
                        <td>{{ $rej->updated_at->format('Y-m-d') }}</td>
                        <td>
                            <form action="{{ route('admin.tenant-requests.approve', $rej->id) }}" method="POST" style="display:inline;">
                                @csrf
                                <button type="submit" class="btn-approve">Approve</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">No rejected requests.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
