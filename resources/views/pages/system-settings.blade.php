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
        <h4>System Settings</h4>
        <p class="text-muted">Manage global billing settings like currency</p>

        {{-- UNIVERSAL ALERTS --}}
        @if (session('success') || session('db_success'))
            <div class="alert alert-success mt-3">
                {{ session('success') ?? session('db_success') }}
            </div>
        @endif

        @if (session('db_error'))
            <div class="alert alert-danger mt-3">{{ session('db_error') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger mt-3">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form action="{{ route('system-settings.update') }}" method="POST">
            @csrf

            <div class="mb-3">
                <label class="form-label">Default Currency</label>
                <select name="currency" class="form-control" required>
                    @foreach ($currencies as $code => $label)
                        <option value="{{ $code }}" {{ $setting->currency === $code ? 'selected' : '' }}>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Add Auto Backup Toggle --}}
            <div class="form-check mt-3">
            <input class="form-check-input" type="checkbox" name="auto_backup_enabled" id="auto_backup_enabled" value="1"
                {{ $setting->auto_backup_enabled ? 'checked' : '' }}>
            <label class="form-check-label" for="auto_backup_enabled">
                Enable Daily Automatic Backup (2:00 AM)
            </label>
            </div>

            {{-- Backup folder path input, show only if checkbox checked --}}
            <div class="mt-3" id="backupPathContainer" style="{{ $setting->auto_backup_enabled ? '' : 'display:none;' }}">
                <label for="backup_storage_path" class="form-label">Backup Folder Path</label>
                <input type="text" name="backup_storage_path" id="backup_storage_path" class="form-control"
                    placeholder="Enter full folder path to store backups"
                    value="{{ old('backup_storage_path', $setting->backup_storage_path) }}">
            </div>


            @if ($setting->last_auto_backup_at)
                <p class="text-muted mt-2" style="text-align:left;font-size:0.8rem;">Last auto backup: {{ \Carbon\Carbon::parse($setting->last_auto_backup_at)->diffForHumans() }}</p>
            @endif


            <button type="submit" class="btn btn-primary">Update Settings</button>
        </form>

        

        <?php /* <form action="{{ route('system-settings.update') }}" method="POST">
            @csrf

            <!-- existing currency selector -->
            <button type="submit" class="btn btn-primary">Update Settings</button>

            {{-- Add Auto Backup Toggle --}}
            <div class="form-check mt-3">
            <input class="form-check-input" type="checkbox" name="auto_backup_enabled" id="auto_backup_enabled" value="1"
                {{ $setting->auto_backup_enabled ? 'checked' : '' }}>
            <label class="form-check-label" for="auto_backup_enabled">
                Enable Daily Automatic Backup (2:00 AM)
            </label>
            </div>
        </form> */?>

        <hr class="my-4">
        <h5 class="mb-3">Database Backup & Restore</h5>

        {{-- BACKUP FORM --}}
        <form action="{{ route('system-settings.backup') }}" method="POST" class="mb-4">
            @csrf
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="full_backup" id="full_backup" value="1">
                <label class="form-check-label" for="full_backup">
                    Backup all data (ignore date range)
                </label>
            </div>

            <div class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">From Date</label>
                    <input type="date" name="from_date" class="form-control" >
                </div>
                <div class="col-md-4">
                    <label class="form-label">To Date</label>
                    <input type="date" name="to_date" class="form-control" >
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-success w-100 " style="background-color:#764ba2;border:none;color:white;font-weight:bold;">
                        <i class="bi bi-download" style="color:white;"></i> Backup Records
                    </button>
                </div>
            </div>
        </form>

        


        {{-- RESTORE FORM --}}
        <form action="{{ route('system-settings.restore') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="row g-2 align-items-end">
                <div class="col-md-8">
                    <label class="form-label">Upload SQL Backup</label>
                    <input type="file" name="sql_file" class="form-control" accept=".sql" required>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-upload" style="color:white;"></i> Restore Backup
                    </button>
                </div>
            </div>
        </form>

        {{--@if (session('db_success'))
            <div class="alert alert-success mt-3">{{ session('db_success') }}</div>
        @endif

        @if (session('db_error'))
            <div class="alert alert-danger mt-3">{{ session('db_error') }}</div>
        @endif--}}

    </div>
</div>
@endsection
@push('scripts')
{{-- Show/hide backup folder path input based on checkbox --}}

<script>
    document.getElementById('auto_backup_enabled').addEventListener('change', function () {
        const container = document.getElementById('backupPathContainer');
        container.style.display = this.checked ? 'block' : 'none';
    });
</script>
@endpush
