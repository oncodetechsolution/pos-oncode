@extends('layouts.admin')

@section('title', 'System Announcements')

@section('content')
<link rel="stylesheet" href="{{ asset('admin/announcements.css') }}">

<div class="announcements-container">
    <div class="page-header">
        <h1 class="page-title">System Announcements</h1>
        <a href="{{ route('announcements.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> New Announcement
        </a>
    </div>

    @if(session('success'))
        <div class="flash-message success">{{ session('success') }}</div>
    @endif

    <div class="table-card">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Level</th>
                    <th>Status</th>
                    <th>Visible From</th>
                    <th>Visible Until</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($announcements as $a)
                    <tr>
                        <td>{{ $a->title }}</td>
                        <td>
                            <span class="badge level-{{ $a->level }}">{{ ucfirst($a->level) }}</span>
                        </td>
                        <td>
                            @if($a->is_active)
                                <span class="status-badge status-active">Active</span>
                            @else
                                <span class="status-badge status-inactive">Inactive</span>
                            @endif
                        </td>
                        <td>{{ $a->starts_at?->format('M d, Y, h:i A') ?? '—' }}</td>
                        <td>{{ $a->ends_at?->format('M d, Y, h:i A') ?? '—' }}</td>
                        <td class="actions">
                            <a href="{{ route('announcements.edit', $a) }}" class="action-btn btn-edit" title="Edit">
                                <i class="bi bi-pencil-square"></i>
                            </a>
                            <form action="{{ route('announcements.destroy', $a) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this announcement?');" style="display:inline;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="action-btn btn-delete" title="Delete">
                                    <i class="bi bi-trash3"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center">No announcements found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection