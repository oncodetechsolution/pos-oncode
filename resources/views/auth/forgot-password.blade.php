@extends('layouts.auth')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/auth.css') }}">
@endpush

@section('content')
<div class="auth-container">
    <div class="auth-left">
        <h2>Forgot Password?</h2>
        <p>No problem. Enter your email address and we'll send you an OTP to reset your password.</p>

        @if (session('status'))
            <div class="alert alert-success" style="color:green;font-size:0.9rem;margin-bottom:3px;">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul style="margin-bottom: 0;">
                    @foreach ($errors->all() as $error)
                        <li style="list-style: none;color:red;font-size:0.9rem;margin-bottom:3px;">{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('password.send.otp') }}">
            @csrf
            <input type="email" name="email" placeholder="Email address" required autofocus value="{{ old('email') }}">

            <button type="submit">Send Password Reset OTP</button>

            <div class="signup-row">
                <a href="{{ route('login') }}" class="forgot-password">Back to Login</a>
            </div>
        </form>
    </div>

    <div class="auth-right">
        @if($appSettings && app_logo_exists())
            <img src="{{ route('admin.app.logo') }}" alt="{{ $appSettings->app_name ?? 'Logo' }}" class="auth-logo">
        @else
            <h1>{{ $appSettings->app_name ?? config('app.name', 'BillTrack') }}</h1>
            <p>Simplifying Billing. Empowering Business</p>
        @endif
    </div>
</div>
@endsection