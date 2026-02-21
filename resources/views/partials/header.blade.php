<div class="header">
    <div class="search-bar">
        <i class="fas fa-search"></i>
        <input type="text" placeholder="Search anything..." class="search-input"/> 

    </div>
    <div class="header-right">
        <?php /*<i class="fas fa-bell"></i> */ ?>
        {{-- Link the bell icon to the new notifications page --}}
        <a href="{{ route('tenant.notifications.index') }}" title="Notifications">
            <i class="fas fa-bell"></i>
        </a>

        <?php /* @if($authUser && ($authUser->isAdmin() ?? false)) */ ?>
        @if($authUser && $authUser->isAdmin() && $authUser->canManageSubAdmins())
            <a href="{{ route('subadmins.index') }}" class="subadmin-link" title="Manage Sub-Admins">
                <i class="fas fa-users-cog"></i>
            </a>
        @endif

        <!-- <div class="profile-container"> -->
            

            <div class="profile-container">
                @if (!empty($authUser?->profile_image))
                    <?php /* <img src="{{ asset($authUser->profile_image) }}" alt="Profile" class="profile-image"> */?>
                    <img src="{{ route('user.profile.image', $authUser->id ?? $user->id) }}" alt="Profile" class="profile-image">

                @else
                    <div class="profile-image bg-secondary-subtle"></div>
                @endif
                <div class="user-info profile-tooltip">
                    <span class="user-name">{{ $authUser?->name ?? 'Guest' }}</span>
                    <span class="user-email">{{ $authUser?->email ?? '' }}</span>
                </div>
            </div>


        <!-- </div> -->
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