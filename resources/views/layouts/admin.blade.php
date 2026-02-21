<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>BillTrack</title>
    <!-- //nizka -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

     <!-- Optional Bootstrap Icons  //altaf -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">

    <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}">
    <!-- <link rel="stylesheet" href="{{ asset('css/header.css') }}"> -->
     <link rel="stylesheet" href="{{ asset('css/glass-header.css') }}">

    @stack('styles')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
    <?php /*@php
        $authUser = auth()->user();
    @endphp */?>
    <div class="app-container">
        @include('partials.admin-sidebar')
        <div class="main-content">
            @include('partials.admin-header')
            <div class="page-content">
                @yield('content')
            </div>
        </div>
    </div>
     <script>
    </script>
    <!-- //altaf -->
    <!-- Bootstrap JS Bundle CDN (with Popper) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    

  <?php /* @push('scripts') */ ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    fetchUnreadCount();
    // Poll every 30 seconds to update notification count dynamically
    setInterval(fetchUnreadCount, 30000);

    //sidebar
    const sidebar = document.querySelector('.sidebar');
    const toggleBtn = document.querySelector('.sidebar-toggle');
    const mainContent = document.querySelector('.main-content');

    if (toggleBtn && sidebar && mainContent) {
        // Function to apply state
        const applySidebarState = (isCollapsed) => {
            if (isCollapsed) {
                sidebar.classList.add('collapsed');
                mainContent.style.marginLeft = 'var(--sidebar-collapsed-width, 80px)';
            } else {
                sidebar.classList.remove('collapsed');
                mainContent.style.marginLeft = 'var(--sidebar-expanded-width, 250px)';
            }
        };

        // Check localStorage for saved state on page load
        let isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
        applySidebarState(isCollapsed);

        // Event listener for the toggle button
        toggleBtn.addEventListener('click', function() {
            isCollapsed = !sidebar.classList.contains('collapsed');
            localStorage.setItem('sidebarCollapsed', isCollapsed);
            applySidebarState(isCollapsed);
        });
    }
    
    // Dropdown logic for Reports
    const dropdown = document.getElementById('reports-dropdown');
    if (dropdown) {
        const toggle = dropdown.querySelector('.dropdown-toggle');
        toggle.addEventListener('click', function(e) {
            if (sidebar.classList.contains('collapsed')) {
                e.preventDefault();
                return;
            }
            dropdown.classList.toggle('open');
        });
    }
});

function fetchUnreadCount() {
    fetch('/admin/notifications/unread-count')
        .then(res => res.json())
        .then(data => {
            const bell = document.querySelector('.notification-bell');
            if (!bell) return;

            const existing = bell.querySelector('.notification-count');
            if (existing) existing.remove();

            if (data.count > 0) {
                const span = document.createElement('span');
                span.classList.add('notification-count');
                span.textContent = data.count;
                bell.appendChild(span);
            }
        })
        .catch(err => console.error('Error loading notification count:', err));
}
</script>

</script>
@stack('scripts')
<?php /* @endpush */ ?>
  
</body>
</html>
