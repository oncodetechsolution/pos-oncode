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
        <h4>Personal Information</h4>
        <p class="text-muted">Update your profile details</p>

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <form action="{{ route('update-profile') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="text-center mb-4">
                {{--@if ($user->profile_image ?? false)
                    <img src="{{ asset($user->profile_image) }}" class="profile-img">
                    <?php /*<img src="{{ route('user.profile.image', $authUser->id ?? $user->id) }}" alt="Profile" class="profile-img"> */?>

                @else
                    <div class="profile-img bg-secondary d-inline-block"></div>
                @endif--}}
                @if ($user->profile_image)
                    {{-- ✅ FIX: Using the correct route to display the blob image from the database --}}
                    <img src="{{ route('user.profile.image', $user->id) }}" alt="{{ $user->name }}" class="profile-img">
                @else
                    {{-- ✅ FIX: Using our new placeholder class --}}
                    <div class="profile-img profile-image-placeholder">Image</div>
                @endif
                <div class="mt-2" style="max-width: 300px; margin: 0 auto;">
                    <input type="file" name="profile_image" class="form-control">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Full Name</label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $user->name ?? $authUser->name ?? '') }}" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="{{ old('email', $user->email ?? $authUser->email ?? '') }}" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Phone</label>
                <input type="text" name="phone" class="form-control" value="{{ old('phone', $user->phone ?? $authUser->phone ?? '') }}">
            </div>

            <button type="submit" class="btn btn-primary">Update Changes</button>
        </form>
    </div>
</div>
@endsection