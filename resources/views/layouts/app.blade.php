<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title >BillTrack</title>
    <!-- //nizka -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

     <!-- Optional Bootstrap Icons  //altaf -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">

    <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}">
    <!-- <link rel="stylesheet" href="{{ asset('css/header.css') }}"> -->
     <link rel="stylesheet" href="{{ asset('css/glass-header.css') }}">
     <link rel="stylesheet" href="{{ asset('css/support-widget.css') }}">
     


    @stack('styles')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="{{ request()->routeIs('tenant.notifications.index') ? 'page-notifications' : '' }}">
    <?php /*@php
        $authUser = auth()->user();
    @endphp */?>
    <div class="app-container">
        @include('partials.sidebar')
        <div class="main-content">
            @include('partials.header')
            <div class="page-content">
                {{-- Only include the pop-up announcements if we are NOT on the notifications page. --}}
                @if (!request()->routeIs('tenant.notifications.index'))
                    @include('partials._announcements')
                @endif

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
    @stack('scripts')
    <!-- <script>
    document.addEventListener('DOMContentLoaded', function() {
        const dropdown = document.getElementById('reports-dropdown');
        if (dropdown) {
            const toggle = dropdown.querySelector('.dropdown-toggle');
            const content = dropdown.querySelector('.dropdown-content');

            toggle.addEventListener('click', function(e) {
                e.preventDefault();
                dropdown.classList.toggle('open');
                if (dropdown.classList.contains('open')) {
                    content.style.display = 'block';
                } else {
                    content.style.display = 'none';
                }
            });

            // Keep the menu open if the current page is a report page
            if (dropdown.classList.contains('active')) {
                 content.style.display = 'block';
            }
        }
    });


    //report print
     const printBtn = document.querySelector('.action-btn.print');
        if (printBtn) {
            printBtn.addEventListener('click', function(e) {
                e.preventDefault();
                document.body.classList.add('is-printing');
                window.print();
            });

            window.addEventListener('afterprint', () => {
                document.body.classList.remove('is-printing');
            });
        }
</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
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
    
    
});
</script> -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        
        // --- SCRIPT 1: GENERIC DROPDOWN HANDLER (THE FIX) ---
        // This script finds ALL dropdowns in the sidebar and makes them clickable.
        const allDropdowns = document.querySelectorAll('.sidebar .nav-dropdown');

        allDropdowns.forEach(dropdown => {
            const toggle = dropdown.querySelector('.dropdown-toggle');
            if (toggle) {
                toggle.addEventListener('click', function(e) {
                    e.preventDefault();
                    // Just toggle the 'open' class on the main container
                    dropdown.classList.toggle('open');
                });
            }
        });

        // --- SCRIPT 2: SIDEBAR COLLAPSE/EXPAND HANDLER ---
        // (This is your existing, working script for the main toggle button)
        const sidebar = document.querySelector('.sidebar');
        const toggleBtn = document.querySelector('.sidebar-toggle');
        const mainContent = document.querySelector('.main-content');

        if (toggleBtn && sidebar && mainContent) {
            const applySidebarState = (isCollapsed) => {
                if (isCollapsed) {
                    sidebar.classList.add('collapsed');
                } else {
                    sidebar.classList.remove('collapsed');
                }
                // NOTE: The margin-left is now handled purely by CSS for a smoother transition,
                // so we don't need to set it with JavaScript anymore.
            };

            let isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
            applySidebarState(isCollapsed);

            toggleBtn.addEventListener('click', function() {
                isCollapsed = !sidebar.classList.contains('collapsed');
                localStorage.setItem('sidebarCollapsed', isCollapsed);
                applySidebarState(isCollapsed);
            });
        }
        
        // --- SCRIPT 3: REPORT PRINT HANDLER ---
        // (Your existing, working script for printing)
        const printBtn = document.querySelector('.action-btn.print');
        if (printBtn) {
            printBtn.addEventListener('click', function(e) {
                e.preventDefault();
                document.body.classList.add('is-printing');
                window.print();
            });

            window.addEventListener('afterprint', () => {
                document.body.classList.remove('is-printing');
            });
        }
    });
    </script>

</body>
</html>
