<div class="sidebar1">
    <div class="nav flex-column nav-pills p-3">

        <a class="nav-link {{ request()->routeIs('profile-settings') ? 'active' : '' }}" 
           href="{{ route('profile-settings') }}">
           My Profile
        </a>

        {{-- ✅ ADD: New link for Shop Profile --}}
        <a class="nav-link {{ request()->routeIs('shop-profile-settings') ? 'active' : '' }}" 
           href="{{ route('shop-profile-settings') }}">
           Shop Profile
        </a>

        <a class="nav-link {{ request()->routeIs('security-settings') ? 'active' : '' }}" 
           href="{{ route('security-settings') }}">
           Security
        </a>

        <a class="nav-link {{ request()->routeIs('system-settings') ? 'active' : '' }}" 
           href="{{ route('system-settings') }}">
           System
        </a>

    </div>
</div>