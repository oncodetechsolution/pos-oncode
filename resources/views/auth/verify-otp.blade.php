@extends('layouts.auth')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/auth.css') }}">
@endpush

@section('content')
<div class="auth-container">
    <div class="auth-left">
        <h2>Verify Your Identity</h2>
        <p>An OTP has been sent to your email. Please enter it below.</p>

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

        <form method="POST" action="{{ route('password.verify.otp') }}">
            @csrf
            <input type="text" name="otp" placeholder="Enter 6-digit OTP" required autofocus pattern="\d{6}" title="Please enter a 6-digit number.">

            <button type="submit">Verify & Reset Password</button>

            <div class="signup-row">
                <a href="{{ route('password.request') }}" class="forgot-password">Didn't get an OTP? Resend.</a>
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