@extends('layouts.app')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

<link rel="stylesheet" href="{{ asset('css/profile-settings.css') }}">
@endpush

@section('content')

<div class="settings-container">

    @include('partials._settings-sidebar')

    <div class="content">
        <h4>Change Password</h4>
        <p class="text-muted">Update your password for security purpose</p>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <form action="{{ route('update-password') }}" method="POST">
            @csrf
            {{--<h5>Change Password</h5>--}}

            <div class="mb-3 password-wrapper">
                <label class="form-label">Current Password</label>
                <input type="password" class="form-control" name="current_password" id="current_password" required>
                <i onclick="togglePassword('current_password')" class="fas fa-eye"></i>
            </div>

            <div class="mb-3 password-wrapper">
                <label class="form-label">New Password</label>
                <input type="password" class="form-control" name="new_password" id="new_password" required>
                <i onclick="togglePassword('new_password')" class="fas fa-eye"></i>
            </div>

            <div class="mb-3 password-wrapper">
                <label class="form-label">Re-enter New Password</label>
                <input type="password" class="form-control" name="new_password_confirmation" id="confirm_password" required>
                <i onclick="togglePassword('confirm_password')" class="fas fa-eye"></i>
            </div>

            <button type="submit" class="btn btn-primary">Update Changes</button>
        </form>
    </div>
</div>

<script>
function togglePassword(id) {
    const input = document.getElementById(id);
    input.type = input.type === 'password' ? 'text' : 'password';
}
</script>
@endsection
