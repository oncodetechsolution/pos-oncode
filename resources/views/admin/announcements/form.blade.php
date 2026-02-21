@extends('layouts.admin')

@section('title', isset($announcement) ? 'Edit Announcement' : 'New Announcement')

@section('content')
{{-- We'll create a new, dedicated CSS file for the form to avoid conflicts --}}
<link rel="stylesheet" href="{{ asset('admin/announcements.css') }}">

<div class="form-container">
    <div class="form-header">
        <h1 class="form-title">{{ isset($announcement) ? 'Edit' : 'Create' }} Announcement</h1>
        <a href="{{ route('announcements.index') }}" class="btn btn-secondary">Back to List</a>
    </div>

    <div class="form-card">
        <form action="{{ isset($announcement) ? route('announcements.update', $announcement) : route('announcements.store') }}" method="POST">
            @csrf
            @if(isset($announcement))
                @method('PUT')
            @endif

            {{-- Title --}}
            <div class="form-group">
                <label for="title">Title</label>
                <input type="text" id="title" name="title" value="{{ old('title', $announcement->title ?? '') }}" required>
                @error('title') <div class="form-error">{{ $message }}</div> @enderror
            </div>

            {{-- Body --}}
            <div class="form-group">
                <label for="body">Body (Description)</label>
                <textarea id="body" name="body" rows="5" required>{{ old('body', $announcement->body ?? '') }}</textarea>
                @error('body') <div class="form-error">{{ $message }}</div> @enderror
            </div>

            {{-- Level and Scheduling Row --}}
            <div class="form-row">
                <div class="form-group">
                    <label for="level">Level</label>
                    <select id="level" name="level">
                        @foreach(['info','warning','critical'] as $lvl)
                            <option value="{{ $lvl }}" {{ (old('level', $announcement->level ?? 'info') === $lvl) ? 'selected' : '' }}>{{ ucfirst($lvl) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label for="starts_at">Starts At</label>
                    <input type="datetime-local" id="starts_at" name="starts_at" value="{{ old('starts_at', isset($announcement->starts_at) ? $announcement->starts_at->format('Y-m-d\TH:i') : '') }}">
                    <small class="form-hint">Leave blank to start immediately.</small>
                </div>
                <div class="form-group">
                    <label for="ends_at">Ends At</label>
                    <input type="datetime-local" id="ends_at" name="ends_at" value="{{ old('ends_at', isset($announcement->ends_at) ? $announcement->ends_at->format('Y-m-d\TH:i') : '') }}">
                    <small class="form-hint">Leave blank to never expire.</small>
                </div>
            </div>

            {{-- Is Active Checkbox --}}
            <div class="form-group">
                 <label class="checkbox-label" for="is_active">
                    <input type="checkbox" id="is_active" name="is_active" value="1" class="checkbox" {{ old('is_active', $announcement->is_active ?? true) ? 'checked' : '' }}>
                    <span>Active (Visible to tenants)</span>
                </label>
            </div>

            {{-- Action Buttons --}}
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-circle"></i> {{ isset($announcement) ? 'Update Announcement' : 'Save Announcement' }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection