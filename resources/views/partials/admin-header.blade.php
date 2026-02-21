<div class="header">
    <div class="search-bar">
        <i class="fas fa-search"></i>
        <input type="text" placeholder="Search anything..." class="search-input"/> 

    </div>
    <div class="header-right">
        
        @php
        use App\Models\Notification;
        $unreadCount = Notification::where('is_read', false)->count();
        @endphp

        <a href="{{ route('admin.notifications') }}" class="notification-bell">
            <i class="fas fa-bell"></i>
            @if($unreadCount > 0)
                <span class="notification-count">{{ $unreadCount }}</span>
            @endif
        </a>
          


        <div class="profile-container">
            
            @if (!empty($authAdmin?->profile_image))
                <img src="{{ asset($authAdmin->profile_image) }}" alt="Profile" class="profile-image">
            @else
                <img src="{{ asset('assets/profile.webp') }}" alt="Profile" class="profile-image">
            @endif

            <div class="user-info profile-tooltip">
                <span class="user-name">{{ $authAdmin?->name ?? 'Admin' }}</span>
                <span class="user-email">{{ $authAdmin?->email ?? 'admin@example.com' }}</span>
            </div>


        </div>
    </div>
</div>
<!-- Add this script to your main layout file, e.g., app.blade.php -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const profileContainer = document.querySelector('.profile-container');

    if (profileContainer) {
        // --- Toggles the tooltip when the profile image/container is clicked ---
        profileContainer.addEventListener('click', function (event) {
            // Stop the click from bubbling up to the window listener immediately
            event.stopPropagation(); 
            this.classList.toggle('active');
        });

        // --- Closes the tooltip if the user clicks anywhere else on the page ---
        window.addEventListener('click', function (event) {
            // If the click is outside the profile container and the container is active
            if (!profileContainer.contains(event.target) && profileContainer.classList.contains('active')) {
                profileContainer.classList.remove('active');
            }
        });
    }
});
</script>