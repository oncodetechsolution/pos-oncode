@extends('layouts.admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('admin/settings.css') }}">
@endpush

@section('content')

@if(session('success'))
    <div class="alert-box success-alert">{{ session('success') }}</div>
@endif

@if(session('error'))
    <div class="alert-box error-alert">{{ session('error') }}</div>
@endif

@if($errors->any())
    <div class="alert-box error-alert">
        <ul>
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="tabs">
    <button class="tab-btn active" onclick="switchTab('account')">Profile Settings</button>
    <button class="tab-btn" onclick="switchTab('backup')">System Settings</button>
</div>

<!-- Account Settings Tab -->
<div id="tab-account" class="tab-content active">
    <div class="settings-wrapper">
      <div class="settings-section">
          {{--<h2>Update Profile</h2>--}}
          
          <form action="{{ route('admin.settings.updateProfile') }}" method="POST">
              @csrf
              <label>Name:</label>
              {{-- Use the $authAdmin variable provided by your AppServiceProvider --}}
              <input type="text" name="name" value="{{ old('name', $authAdmin->name ?? '') }}" required>

              <label>Email:</label>
              {{-- Use the $authAdmin variable here as well --}}
              <input type="email" name="email" value="{{ old('email', $authAdmin->email ?? '') }}" required>

              <button type="submit" class="btn-save">Save Changes</button>
          </form>

      </div>
    {{-- ✅ START: Updated Application Settings form --}}
        <div class="settings-section">
            <form action="{{ route('admin.settings.updateApp') }}" method="POST" enctype="multipart/form-data">
                @csrf
                
                {{-- Logo Preview and Upload --}}
                <div class="profile-image-section">
                    <label>Application Logo:</label>
                    @if($setting->app_logo)
                        <img src="{{ route('admin.app.logo') }}" alt="App Logo" class="current-logo">
                    @else
                        <div class="logo-placeholder">No Logo</div>
                    @endif
                    <input type="file" name="app_logo">
                </div>

                <label>Application Name:</label>
                <input type="text" name="app_name" value="{{ old('app_name', $setting->app_name) }}" placeholder="e.g., BillTrack Pro">

                <label>Contact Phone:</label>
                <input type="text" name="app_phone" value="{{ old('app_phone', $setting->app_phone) }}" placeholder="e.g., +1 234 567 890">

                <label>Contact Email:</label>
                <input type="email" name="app_email" value="{{ old('app_email', $setting->app_email) }}" placeholder="e.g., support@example.com">

                <button type="submit" class="btn-save">Save App Settings</button>
            </form>
        </div>

    <div class="settings-section">
        {{--<h2>Change Password</h2>--}}
        <form action="{{ route('admin.settings.updatePassword') }}" method="POST">
            @csrf
            <label>New Password:</label>
            <input type="password" name="password" placeholder="Enter new password" required>

            <label>Confirm Password:</label>
            <input type="password" name="password_confirmation" placeholder="Re-enter password" required>

            <button type="submit" class="btn-save">Change Password</button>
        </form>
    </div>
</div>
</div>

<!-- Backup Tab -->
<div class="tab-content" id="tab-backup">
  <div class="settings-wrapper">
    {{-- ✅ START: NEW PAYMENT GATEWAY SECTION --}}
    <div class="settings-section">
        <h2>Payment Gateway Settings</h2>
        <p class="description">Enable or disable the payment requirement during tenant registration.</p>
        <form action="{{ route('admin.settings.payment.update') }}" method="POST">
            @csrf
            <div class="setting-row">
                <div>
                    <strong>Enable Payment Gateway</strong><br>
                    <small>If enabled, users must pay to register. If disabled, they can register and be invoiced later.</small>
                </div>
                <label class="toggle-switch">
                    {{-- Use the $setting variable passed from your controller --}}
                    <input type="checkbox" name="payment_gateway_enabled" {{ $setting->payment_gateway_enabled ? 'checked' : '' }}>
                    <span class="slider"></span>
                </label>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn-save">Save Payment Settings</button>
            </div>
        </form>
    </div>
    {{-- ✅ END: NEW PAYMENT GATEWAY SECTION --}}

    <hr> {{-- Separator --}}

    <div class="settings-section">
      <h2>Backup & Restore Settings</h2>
      <form action="{{ route('settings.toggleAutoBackup') }}" method="POST">
        @csrf
        <?php /* <div class="form-check">
          <input type="checkbox" class="form-checkbox" name="auto_backup_enabled" id="auto_backup" value="1"
            {{ $setting->auto_backup_enabled ? 'checked' : '' }}>
          <label for="auto_backup">Enable Daily Backup at 2:00 AM</label>
        </div> */ ?>
        {{-- ✅ START: MODIFIED "Enable Daily Backup" CHECKBOX --}}
          <div class="setting-row">
              <div>
                  <strong>Enable Daily Backup</strong><br>
                  <small>Automatically backs up the database daily at 2:00 AM.</small>
              </div>
              <label class="toggle-switch">
                  <input type="checkbox" class="form-checkbox" name="auto_backup_enabled" id="auto_backup" value="1" {{ $setting->auto_backup_enabled ? 'checked' : '' }}>
                  <span class="slider"></span>
              </label>
          </div>
        {{-- ✅ END: MODIFIED CHECKBOX --}}

        <div id="backupPathContainer" class="form-checkbox" style="{{ $setting->auto_backup_enabled ? '' : 'display:none;' }}">
          <label for="backup_storage_path">Backup Folder Path :</label>
          <input type="text" name="backup_storage_path" value="{{ old('backup_storage_path', $setting->backup_storage_path) }}" required>
        </div>
        <button class="btn-save" type="submit">Enable Scheduled Backup</button>
      </form>

      @if($setting->last_auto_backup_at)
        <p class="timestamp">Last auto backup: {{ $setting->last_auto_backup_at->diffForHumans() }}</p>
      @endif
    </div>

    <hr>

    <div class="settings-section">
      {{--<h2>Manual Backup</h2>--}}
      
      <form action="{{ route('settings.backup') }}" method="POST">
            @csrf
            <?php /* <div class="form-check">
                <input type="checkbox" name="full_backup" id="full_backup">
                <label for="full_backup">Backup all data</label>
            </div> */ ?>
            {{-- ✅ START: MODIFIED "Backup all data" CHECKBOX --}}
            <div class="setting-row">
                <strong>Backup all data</strong>
                <label class="toggle-switch">
                    <input type="checkbox" name="full_backup" id="full_backup">
                    <span class="slider"></span>
                </label>
            </div>
            {{-- ✅ END: MODIFIED CHECKBOX --}}

            <div class="form-row">
                <div>
                    <label>From :</label>
                    <input type="date" name="from_date">
                </div>
                <div>
                    <label>To :</label>
                    <input type="date" name="to_date">
                </div>
            </div>

            <button class="btn-save" type="submit">Download Backup</button>
        </form>

    </div>

    <hr>

    <div class="settings-section">
      {{--<h2>Restore Backup</h2>--}}
      <?php  /*
      <form action="{{ route('settings.restore') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="row">
          <div><label>Upload SQL</label><input type="file" name="sql_file" accept=".sql" required></div>
          <div><button class="btn-save" type="submit">Restore</button></div>
        </div>
      </form> */?>
      <form action="{{ route('settings.restore') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="form-row">
            <div>
                <label>Upload SQL :</label>
                <input type="file" name="sql_file" accept=".sql" required>
            </div>
        </div>
        <button class="btn-save" type="submit">Restore Backup</button>
    </form>

    </div>
  </div>
</div>


<script>
    function switchTab(tab) {
        document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
        document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));

        document.querySelector(`.tab-btn[onclick="switchTab('${tab}')"]`).classList.add('active');
        document.getElementById(`tab-${tab}`).classList.add('active');
    }

    document.getElementById('auto_backup').addEventListener('change', e => {
        document.getElementById('backupPathContainer').style.display = e.target.checked ? '' : 'none';
    });
</script>
@endsection
