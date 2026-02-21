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
        <h4>Shop Information</h4>
        <p class="text-muted">Update your shop's public profile and logo.</p>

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

        <form action="{{ route('update-shop-profile') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="text-center mb-4">
                @if ($shopProfile->shop_logo)
                    <img src="{{ route('shop.logo') }}" alt="Shop Logo" class="profile-img">
                @else
                    <div class="profile-img profile-image-placeholder">Logo</div>
                @endif
                <div class="mt-2" style="max-width: 300px; margin: 0 auto;">
                    <label class="form-label">Upload New Logo</label>
                    <input type="file" name="shop_logo" class="form-control">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Shop Name</label>
                <input type="text" name="shop_name" class="form-control" value="{{ old('shop_name', $shopProfile->shop_name ?? '') }}">
            </div>
            
            <div class="mb-3">
                <label class="form-label">Shop Address</label>
                <textarea name="shop_address" class="form-control" rows="3">{{ old('shop_address', $shopProfile->shop_address ?? '') }}</textarea>
            </div>

            <div class="mb-3">
                <label class="form-label">Shop Phone</label>
                <input type="text" name="shop_phone" class="form-control" value="{{ old('shop_phone', $shopProfile->shop_phone ?? '') }}">
            </div>

            <div class="mb-3">
                <label class="form-label">Shop Email</label>
                <input type="email" name="shop_email" class="form-control" value="{{ old('shop_email', $shopProfile->shop_email ?? '') }}">
            </div>

            <button type="submit" class="btn btn-primary">Update Shop Profile</button>
        </form>
    </div>
</div>
@endsection