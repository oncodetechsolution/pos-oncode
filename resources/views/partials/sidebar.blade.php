<!DOCTYPE html>
<html lang="en">
<body>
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
            @php $user = $authUser; @endphp

            <a href="{{ route('dashboard') }}" class="{{ request()->is('dashboard') ? 'active' : '' }}" data-tooltip="Dashboard">
                <i class="fas fa-tachometer-alt"></i><span class="nav-text">Dashboard</span>
            </a>

            @if($user && $user->hasPermission('billing'))
                <a href="{{ route('invoices.generate') }}" class="{{ request()->is('invoice*') || request()->is('billing*') ? 'active' : '' }}" data-tooltip="Billing">
                    <i class="fas fa-file-invoice-dollar"></i><span class="nav-text">Sales</span>
                </a>
            @endif

            <?php /* @if($user && $user->hasPermission('purchase'))
                <a href="{{ route('purchase.generate') }}" class="{{ request()->is('purchase*') ? 'active' : '' }}" data-tooltip="Purchase">
                    <i class="fas fa-shopping-cart"></i><span class="nav-text">Purchase</span>
                </a>
            @endif */ ?>

            {{-- START: MODIFICATION --}}
            @if($user && $user->hasPermission('purchase'))
                {{-- 1. Add the new Procurement Dropdown --}}
                <div class="nav-dropdown {{ request()->is('procurement*') ? 'active open' : '' }}" id="procurement-dropdown" data-tooltip="Procurement">
                    <button class="dropdown-toggle">
                        <i class="fas fa-dolly-flatbed"></i><span class="nav-text">Procurement</span>
                    </button>
                    <div class="dropdown-content">
                        <a href="{{ route('purchase-orders.create') }}" class="{{ request()->is('procurement/purchase-orders*') ? 'active' : '' }}" data-tooltip="Purchase Orders">
                            <i class="fas fa-file-alt"></i><span class="nav-text">Purchase Orders</span>
                        </a>
                        <a href="{{ route('grns.create') }}" class="{{ request()->is('procurement/grn*') ? 'active' : '' }}" data-tooltip="Goods Received Notes">
                            <i class="fas fa-clipboard-check"></i><span class="nav-text">GRN</span>
                        </a>
                    </div>
                </div>

                {{-- 2. Rename the old Purchase link to be more specific --}}
                <a href="{{ route('purchase.generate') }}" class="{{ request()->is('purchase*') ? 'active' : '' }}" data-tooltip="Purchase Invoice">
                    <i class="fas fa-shopping-cart"></i><span class="nav-text">Purchase Invoices</span>
                </a>
            @endif
            {{-- END: MODIFICATION --}}


            @if($user && $user->hasPermission('expense'))
                <a href="{{ route('expenses.summary') }}" class="{{ request()->routeIs('expenses.summary') ? 'active' : '' }}" data-tooltip="Expense">
                    <i class="fas fa-wallet"></i><span class="nav-text">Expense</span>
                </a>
            @endif

            @if($user && $user->hasPermission('reports'))
                <div class="nav-dropdown {{ request()->is('reports*') ? 'active open' : '' }}" id="reports-dropdown" data-tooltip="Reports">
                    <button class="dropdown-toggle">
                        <i class="fas fa-chart-pie"></i><span class="nav-text">Reports</span>
                    </button>
                    <div class="dropdown-content">
                        <a href="{{ route('reports.transactions') }}" class="{{ request()->is('reports/transactions') ? 'active' : '' }}" data-tooltip="Transaction Statement">
                            <i class="fas fa-book"></i><span class="nav-text">Transaction Statement</span>
                        </a>
                        <a href="{{ route('reports.stock') }}" class="{{ request()->is('reports/stock*') ? 'active' : '' }}" data-tooltip="Stock Report">
                            <i class="fas fa-boxes-stacked"></i><span class="nav-text">Stock Report</span>
                        </a>
                        <a href="{{ route('reports.sales') }}" class="{{ request()->is('reports/sales') ? 'active' : '' }}" data-tooltip="Sales Report">
                            <i class="fas fa-sack-dollar"></i><span class="nav-text">Sales Report</span>
                        </a>
                        <a href="{{ route('reports.purchase') }}" class="{{ request()->is('reports/purchase') ? 'active' : '' }}" data-tooltip="Purchase Report">
                            <i class="fas fa-dolly"></i><span class="nav-text">Purchase Report</span>
                        </a>
                         <a href="{{ route('reports.expenses') }}" class="{{ request()->is('reports/expenses') ? 'active' : '' }}" data-tooltip="Expense Report">
                            <i class="fas fa-receipt"></i><span class="nav-text">Expense Report</span>
                        </a>
                    </div>
                </div>
            @endif

            @if($user && $user->hasPermission('inventory'))
                <a href="{{ route('inventories.index') }}" class="{{ request()->is('inventories*') ? 'active' : '' }}" data-tooltip="Inventory">
                    <i class="fas fa-boxes"></i><span class="nav-text">Inventory</span>
                </a>
            @endif

            @if($user && $user->hasPermission('supplier'))
                <a href="{{ route('supplier.index') }}" class="{{ request()->is('supplier*') ? 'active' : '' }}" data-tooltip="Supplier">
                    <i class="fas fa-truck"></i><span class="nav-text">Supplier</span>
                </a>
            @endif

            @if($user && $user->hasPermission('customers'))
                <a href="{{ route('customers.index') }}" class="{{ request()->is('customers*') || request()->is('form*') ? 'active' : '' }}" data-tooltip="Customer">
                    <i class="fas fa-users"></i><span class="nav-text">Customer</span>
                </a>
            @endif

            @if($user && $user->hasPermission('stock-track'))
                <a href="{{ route('stock.tracking') }}" class="{{ request()->is('stock*') ? 'active' : '' }}" data-tooltip="Stock Tracking">
                    <i class="fas fa-chart-line"></i><span class="nav-text">Stock</span>
                </a>
            @endif

            @if($user && $user->hasPermission('transactions'))
                <a href="{{ route('transactions.index') }}" class="{{ request()->is('transaction*') ? 'active' : '' }}" data-tooltip="Transactions">
                    <i class="fas fa-money-check-alt"></i><span class="nav-text">Transactions</span>
                </a>
            @endif

             
            {{--@if($user && $user->hasPermission('accounts'))
                <a href="{{ route('accounts') }}" class="{{ request()->is('account*') || request()->is('summary') ? 'active' : '' }}">
                    <i class="fas fa-file-invoice"></i> Accounts
                </a>
            @endif--}}

            @if($user && $user->hasPermission('bank'))
                <a href="{{ route('bank.summary') }}" class="{{ request()->routeIs('bank.summary') ? 'active' : '' }}" data-tooltip="Bank">
                    <i class="fas fa-landmark"></i><span class="nav-text">Bank</span>
                </a>
            @endif

            @if($user && $user->hasPermission('setting') && !session()->has('impersonated_tenant_id'))
                <a href="{{ route('profile-settings') }}" class="{{ request()->routeIs('profile-settings', 'security-settings', 'system-settings','shop-profile-settings') ? 'active' : '' }}" data-tooltip="Settings">
                    <i class="fas fa-cogs"></i><span class="nav-text">Settings</span>
                </a>
            @endif

            <a href="#" id="support-sidebar-link" class="nav-item" data-tooltip="Help & Support">
                <i class="fas fa-question-circle"></i> <span class="nav-text">Help & Support</span>
            </a>

        </div>

        <div class="sidebar-footer">
            <form id="logout-form" action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="nav-item logout-button" data-tooltip="Logout">
                    <i class="fas fa-sign-out-alt"></i>
                    <span class="nav-text">
                        @if(session()->has('impersonated_tenant_id'))
                            Exit Tenant View
                        @else
                            Logout
                        @endif
                    </span>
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

{{-- ... your main content ... --}}
{{-- ... your sidebar HTML ... --}}

<!-- Support Widget Feature -->
<div class="support-widget-backdrop" id="support-widget-backdrop">
    <div class="support-widget" id="support-widget">
        <div class="support-header">
            <h3>Help & Support</h3>
            <button class="close-widget" id="close-support-widget">&times;</button>
        </div>
        <div class="support-body">
            <form id="support-form" action="{{ route('tenant.support.store') }}" method="POST">
                @csrf
                <div class="form-group">
                    <label for="support-subject">Subject</label>
                    <input type="text" id="support-subject" name="subject" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="support-message">How can we help?</label>
                    <textarea id="support-message" name="message" class="form-control" required></textarea>
                </div>
                <button type="submit" class="btn-submit-support" id="support-submit-btn">Send Message</button>
            </form>
            <div class="support-success" style="display: none;">
                <div class="icon"><i class="fas fa-check-circle"></i></div>
                <h4>Message Sent!</h4>
                <p>Our team will get back to you shortly.</p>
            </div>
        </div>
    </div>
</div>
<!-- End Support Widget -->

{{-- In your Blade file, find the support widget script --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    const supportLink = document.getElementById('support-sidebar-link');
    const backdrop = document.getElementById('support-widget-backdrop');
    const widget = document.getElementById('support-widget');
    const closeBtn = document.getElementById('close-support-widget');
    const form = document.getElementById('support-form');
    const submitBtn = document.getElementById('support-submit-btn');
    
    if (!widget) {
        console.error("Support widget HTML not found!");
        return;
    }
    const successView = widget.querySelector('.support-success');

    function openWidget(e) {
        if(e) e.preventDefault();
        backdrop.classList.add('active');
        supportLink.classList.add('active'); // Add 'active' class to the link
    }

    function closeWidget() {
        backdrop.classList.remove('active');
        supportLink.classList.remove('active'); // Remove 'active' class from the link
    }

    if (supportLink && backdrop && form && successView) {
        supportLink.addEventListener('click', openWidget);
        closeBtn.addEventListener('click', closeWidget);
        backdrop.addEventListener('click', function(e) {
            if (e.target === backdrop) closeWidget();
        });

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            
            submitBtn.disabled = true;
            submitBtn.textContent = 'Sending...';

            const formData = new FormData(form);

            fetch(form.action, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': formData.get('_token'), 'Accept': 'application/json' },
                body: formData,
            })
            .then(response => {
                if (!response.ok) {
                    // This will now catch the 422 status from our controller
                    return response.json().then(err => { throw err; });
                }
                return response.json();
            })
            .then(data => {
                // ✅ IMPROVEMENT: Handle the 'success: false' case from the backend
                if (data.success) {
                    form.style.display = 'none';
                    successView.style.display = 'block';

                    setTimeout(() => {
                        closeWidget();
                        setTimeout(() => {
                            form.reset();
                            form.style.display = 'block';
                            successView.style.display = 'none';
                            submitBtn.disabled = false;
                            submitBtn.textContent = 'Send Message';
                        }, 500);
                    }, 3000);
                } else {
                    // Show the specific error message from the controller
                    alert(data.message || 'An unknown error occurred. Please try again.');
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Send Message';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                // If the error object has a message, show it. Otherwise, show a generic one.
                alert(error.message || 'A network error occurred. Please check the console and try again.');
                submitBtn.disabled = false;
                submitBtn.textContent = 'Send Message';
            });
        });
    }
});
</script>

</body>
</html>

