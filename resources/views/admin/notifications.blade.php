@extends('layouts.admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('admin/notifications.css') }}">
@endpush

@section('content')
<div class="notifications-container">
    <h1 class="page-title">Notifications</h1>

    <div class="notifications-list">
        @forelse($notifications as $notification)
            <a href="{{ $notification->link }}" 
               class="notification-card {{ $notification->type }}"
               onclick="markAsRead(event, {{ $notification->id }})">
                <div class="icon">
                    <i class="fas {{ $notification->type === 'tenant_request' ? 'fa-user-plus' : 'fa-user-cog' }}"></i>
                </div>
                <div class="message">{!! $notification->message !!}</div>
                <div class="arrow"><i class="fas fa-chevron-right"></i></div>
            </a>
        @empty
            <p class="no-notifications">No notifications available.</p>
        @endforelse
    </div>
</div>
@endsection
@push('scripts')
<script>

function markAsRead(event, id) {
    event.preventDefault();

    const target = event.currentTarget;
    if (!target) return;

    const link = target.getAttribute('href');
    console.log('Notification clicked. ID:', id, '→', link);

    fetch(`/notifications/read/${id}`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json',
        },
    }).then(() => {
        fetchUnreadCount(); // ✅ update the bell immediately
        window.location.assign(link);
    }).catch(err => {
        console.error('Mark as read failed:', err);
        window.location.assign(link);
    });
}
</script>
@endpush