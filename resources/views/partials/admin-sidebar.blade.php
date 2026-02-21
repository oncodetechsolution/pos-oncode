<div class="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo-container">
            @if(app_logo_exists())
                <div class="logo-circle">
                    <img src="{{ route('admin.app.logo') }}" alt="App Logo" class="sidebar-logo">
                </div>
            @endif
            {{-- App name has been removed as requested --}}
        </div>
        <button class="sidebar-toggle" title="Toggle Sidebar">
            <i class="fas fa-chevron-left"></i>
        </button>
    </div>

    <nav class="nav-links">
        <div class="nav-menu">
            <a href="{{ route('admin.dashboard') }}" class="{{ request()->is('admin/dashboard') ? 'active' : '' }}" data-tooltip="Dashboard">
                <i class="fas fa-tachometer-alt"></i><span class="nav-text">Dashboard</span>
            </a>
            <a href="{{ route('admin.packages.index') }}" class="{{ request()->is('admin/packages') ? 'active' : '' }}" data-tooltip="Client Management">
                <i class="fas fa-certificate"></i><span class="nav-text">Packages</span>
            </a>
            <a href="{{ route('admin.tenant-requests') }}" class="{{ request()->is('admin/requests') ? 'active' : '' }}" data-tooltip="Client Requests">
                <i class="fas fa-envelope-open-text"></i><span class="nav-text">Client Requests</span>
            </a>
            <a href="{{ route('admin.tenants') }}" class="{{ request()->is('admin/tenants') ? 'active' : '' }}" data-tooltip="Client Management">
                <i class="fas fa-users-cog"></i><span class="nav-text">Client Management</span>
            </a>
            <a href="{{ route('announcements.index') }}" class="{{ request()->is('admin/announcements*') ? 'active' : '' }}" data-tooltip="Announcements">
                <i class="fa-solid fa-star"></i></i><span class="nav-text">Announcements</span>
            </a>
            {{-- ✅ NEW LINK ADDED HERE --}}
            <a href="{{ route('admin.bank-details.index') }}" class="{{ request()->is('admin/bank-details*') ? 'active' : '' }}" data-tooltip="Bank Details">
                <i class="fas fa-university"></i><span class="nav-text">Bank Details</span>
            </a>

            <a href="{{ route('admin.settings') }}" class="{{ request()->is('admin/settings') ? 'active' : '' }}" data-tooltip="Settings">
                <i class="fas fa-cogs"></i><span class="nav-text">Settings</span>
            </a>
            
            <a href="{{ route('admin.support-tickets.index') }}" class="{{ request()->is('admin/support-tickets*') ? 'active' : '' }}" data-tooltip="Support Tickets">
                <i class="fas fa-life-ring"></i><span class="nav-text">Support Tickets</span>
            </a>
        </div>

        <div class="sidebar-footer">
            <form id="logout-form" action="{{ route('admin.logout') }}" method="POST" style="margin: 0;">
                @csrf
                <button type="submit" class="nav-item logout-button" data-tooltip="Logout">
                    <i class="fas fa-sign-out-alt"></i><span class="nav-text">Logout</span>
                </button>
            </form>
            <div class="developed-by">
                {{--<pre class="nav-text">Developed By Oncode Tech Solutions Pvt Ltd</pre>--}}
                <a href="https://Oncodetech.com" target="_blank" rel="noopener noreferrer" class="developed-by-link">
                    <pre class="nav-text">Developed By Oncode Tech Solutions Pvt Ltd</pre>
                </a>
            </div>
        </div>
    </nav>
</div>