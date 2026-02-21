{{-- ================================================================== --}}
{{-- ✅ Self-Contained Alert Partial (HTML & CSS)                      --}}
{{-- ================================================================== --}}

{{-- This style block will only be rendered if there are messages to show --}}
@if ($errors->any() || session('success') || session('error'))
<style>
    .alert-container {
        padding: 0 1rem; /* Add some horizontal padding */
        margin-bottom: 1.5rem;
    }
    .alert-box {
        padding: 15px 20px;
        border-radius: 8px;
        font-family: sans-serif;
        font-size: 0.95rem;
        border: 1px solid transparent;
        position: relative;
    }
    .alert-box h5 {
        margin-top: 0;
        margin-bottom: 10px;
        font-weight: bold;
        font-size: 1.1rem;
    }
    .alert-box ul {
        margin-bottom: 0;
        padding-left: 20px;
    }
    .alert-box li {
        margin-bottom: 5px;
    }
    .alert-box.alert-danger {
        background-color: #f8d7da;
        border-color: #f5c6cb;
        color: #721c24;
    }
    .alert-box.alert-success {
        background-color: #d4edda;
        border-color: #c3e6cb;
        color: #155724;
    }
</style>

<div class="alert-container">
    {{-- Display Validation Errors --}}
    @if ($errors->any())
        <div class="alert-box alert-danger">
            <h5>Please fix the following errors:</h5>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Display General Success Message --}}
    @if (session('success'))
        <div class="alert-box alert-success" style="{{ $errors->any() ? 'margin-top: 1rem;' : '' }}">
            {{ session('success') }}
        </div>
    @endif

    {{-- Display General Error Message --}}
    @if (session('error'))
        <div class="alert-box alert-danger" style="{{ $errors->any() || session('success') ? 'margin-top: 1rem;' : '' }}">
            {{ session('error') }}
        </div>
    @endif
</div>
@endif