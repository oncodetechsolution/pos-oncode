@extends('layouts.auth')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/auth.css') }}">
@endpush

@section('content')
<div class="auth-container">
    <div class="auth-left">
        <h2>Welcome back!</h2>
        <p>Enter your credentials to access your account</p>

        @if(session('status'))
            <div class="alert alert-success" style="color:green;font-size:0.9rem;margin-bottom:3px;">{{ session('status') }}</div>
        @endif

        

        @if (isset($errors) && $errors->any())
            <div class="alert alert-danger">
                <ul style="margin-bottom: 0;">
                    @foreach ($errors->all() as $error)
                        <li style="list-style: none;color:red;font-size:0.9rem;margin-bottom:3px;">{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif



        <form method="POST" action="{{ route('login') }}">
            @csrf
            <input type="email" name="email" placeholder="Email address" required autofocus>
            {{--<input type="password" name="password" placeholder="Password" required>--}}

            {{-- ✅ START: MODIFIED PASSWORD INPUT --}}
            <div class="password-wrapper">
                <input type="password" name="password" id="password" placeholder="Password" required>
                <i class="fas fa-eye" onclick="togglePassword('password')"></i>
            </div>
            {{-- ✅ END: MODIFIED PASSWORD INPUT --}}

            <div class="options-row">
                <label>
                    <input type="checkbox" name="remember"> Remember me
                </label>
            </div>

            <button type="submit">Login</button>

            <?php /*
            <div class="social-login-buttons">
                <button class="btn-social google">
                    <span class="google-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" width="20" height="20">
                        <path fill="#4285F4" d="M24 9.5c3.8 0 6.4 1.6 7.9 2.9l5.8-5.8C33.8 3.5 29.4 1.5 24 1.5 14.8 1.5 6.9 7.9 3.9 16.5l6.9 5.4C12.5 15.2 17.8 9.5 24 9.5z"/>
                        <path fill="#34A853" d="M46.1 24.5c0-1.6-.1-2.7-.3-3.9H24v7.4h12.5c-.5 3-2.5 5.6-5.4 7.2l6.9 5.4c4-3.6 6.1-8.9 6.1-15.1z"/>
                        <path fill="#FBBC05" d="M10.8 28.2C10.2 26.7 10 25 10 23s.2-3.7.8-5.2L3.9 12.5C1.4 17.1 0 20.9 0 24s1.4 6.9 3.9 11.5l6.9-5.3z"/>
                        <path fill="#EA4335" d="M24 46c6.5 0 11.9-2.1 15.8-5.6l-6.9-5.4c-2 1.4-4.7 2.3-8.9 2.3-6.2 0-11.5-5.7-13.2-13.4l-6.9 5.3C6.9 40.1 14.8 46 24 46z"/>
                        </svg>
                    </span>
                    Sign in with Google
                </button>
                <button type="button" class="btn-social apple">
                    <i class="fab fa-apple"></i> Sign in with Apple
                </button>
            </div>
            */ ?>

            <div class="signup-row">
                <a href="{{ route('password.request') }}" class="forgot-password">Forgot password?</a>                </br>
                <span>Don't have an account?</span>
                <a href="{{ route('register') }}">Sign up</a>
                
                
            </div>
        </form>
    </div>

    <?php /*
    
    
    <div class="auth-right">
        <img src="{{ asset('assets/logo.png') }}" alt="BillTrack Logo" class="auth-logo">
    </div>*/?>
    <div class="auth-right">
        @if($appSettings && app_logo_exists())
            {{-- If a global logo is set, display it --}}
            <img src="{{ route('admin.app.logo') }}" alt="{{ $appSettings->app_name ?? 'Logo' }}" class="auth-logo">
        @else
            {{-- Otherwise, display the app name as text --}}
            <h1>{{ $appSettings->app_name ?? config('app.name', 'BillTrack') }}</h1>
            <p>Simplifying Billing. Empowering Business</p>
        @endif
    </div>


</div>
@endsection
@push('scripts')
<script>
    function togglePassword(id) {
        const input = document.getElementById(id);
        const icon = input.nextElementSibling; // Get the icon
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('bi-eye');
            icon.classList.add('bi-eye-slash'); // Change to slashed eye
        } else {
            input.type = 'password';
            icon.classList.remove('bi-eye-slash');
            icon.classList.add('bi-eye'); // Change back to open eye
        }
    }
</script>
@endpush