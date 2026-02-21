@extends('layouts.app')

@push('styles')
{{-- We still need the CSS for consistent styling --}}
<link rel="stylesheet" href="{{ asset('css/announcements.css') }}">
<style>
    /* Page-specific styling remains the same */
    .notifications-container {
        max-width: 900px;
        margin: 0 auto; /* Removed top margin to align with page-content padding */
        padding: 0; /* Let the parent .page-content handle padding */
    }
    .notifications-header {     
        margin-bottom: 2rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid #e5e7eb;
    }
    .notifications-header h1 {
        font-size: 1.8rem;
        font-weight: bold;
    }
</style>
@endpush

@section('content')
<div class="notifications-container">
    <div class="notifications-header">
        <h1>All Notifications</h1>
    </div>

    {{-- ✅ THE FIX IS HERE ✅ --}}
    {{-- Now we explicitly include the announcements partial in the correct spot. --}}
    {{-- It will render all announcements, including read ones, because we will simplify the partial. --}}
    @include('partials._announcements')
</div>
@endsection