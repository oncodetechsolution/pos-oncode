@extends('layouts.app')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/subadmin.css') }}">
@endpush

@section('content')
<div class="container">
    <div class="header-row">
        <h2>Role-Based Users</h2>
        <a href="{{ route('subadmins.create') }}" class="btn btn-primary">Create User</a> 
        
        <?php /*@if(!session()->has('impersonation_mode') || auth()->check())
            <a href="{{ route('subadmins.create') }}" class="btn btn-primary">Create User</a>
        @endif */?>


    </div>
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-error">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif


    <table class="subadmin-table">
        <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Permissions</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        @foreach($subadmins as $user)
            <tr>
                <td>{{ $user->name }}</td>
                <td>{{ $user->email }}</td>
                <td>{{ implode(', ', $user->permissions ?? []) }}</td>
                <td>
                    <a href="{{ route('subadmins.edit', $user->id) }}" class="btn btn-edit">Edit</a>
                    <form method="POST" action="{{ route('subadmins.destroy', $user->id) }}" style="display:inline;" onsubmit="return confirm('Are you sure?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-delete">Delete</button>
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
@push('scripts')
<script>
    setTimeout(() => {
        document.querySelectorAll('.alert').forEach(el => el.remove());
    }, 4000);
</script>
@endpush
