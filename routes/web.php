<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\InventoryController;
use App\Http\Controllers\CustomerController;
//nizka
use App\Http\Controllers\ProfileController;
//sanjula
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SupplierController;


//altaf
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\InvoiceController;

//shehan-accounts
use App\Http\Controllers\AccountingController;
use App\Http\Controllers\BankAccountController;
use App\Http\Controllers\BankTransactionController;
use App\Http\Controllers\ExpenseController;

//auth
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Auth\AuthController;

//header-search

use App\Http\Controllers\SearchController;

//main-admin
// use App\Http\Controllers\AdminLoginController;
// use App\Http\Controllers\AdminController;

//system-settings
use App\Http\Controllers\SettingController;

//role based -subadmins
use App\Http\Controllers\SubAdminController;

//super-admin
use App\Http\Controllers\SuperAdmin\AuthController as AdminAuthController;
use App\Http\Controllers\SuperAdmin\DashboardController as AdminDashboardController;
use App\Http\Controllers\SuperAdmin\TenantRequestController;
use App\Http\Controllers\SuperAdmin\TenantManagementController;
use App\Http\Controllers\SuperAdmin\NotificationController;
use App\Models\Notification;
use App\Http\Controllers\SuperAdmin\SettingsController as AdminSettingsController;
use App\Http\Controllers\SuperAdmin\SystemBackupController;

//purchase
use App\Http\Controllers\PurchaseController;

//settlement
use App\Http\Controllers\SettlementController;

//report
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReportExportController; 

//inventory import
use App\Http\Controllers\InventoryImportController;
//tenant notification
use App\Http\Controllers\NotificationController as TenantNotificationController;
use App\Http\Controllers\AnnouncementReadController;

//packaes
use App\Http\Controllers\SuperAdmin\PackageController;
// use App\Models\Package;
use App\Http\Controllers\WelcomeController;

//support ticket
use App\Http\Controllers\SupportController;

//payment gateway
use App\Http\Controllers\SuperAdmin\BankDetailsController;
use App\Http\Controllers\SuperAdmin\FileViewController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\GrnController; // Add this
use App\Http\Controllers\GoodsReturnController; // Add this

Route::get('/', [WelcomeController::class, 'index'])->name('welcome');
// ✅ ADD THIS NEW ROUTE for fetching plans dynamically
Route::get('/plans-by-currency/{currency}', [WelcomeController::class, 'getPlansByCurrency'])->name('plans.by.currency');

Route::get('/app-logo', [AdminSettingsController::class, 'getAppLogo'])->name('admin.app.logo');

Route::get('/login', [AuthController::class, 'loginPage'])->name('login');
Route::post('/login', [AuthController::class, 'login']);

// Route::get('/register', [AuthController::class, 'registerPage'])->name('register');
// Route::post('/register', [AuthController::class, 'register']);

// --- NEW Multi-Step Registration Flow ---
// This single GET route will now display all steps based on session data
Route::get('/register', [AuthController::class, 'showRegistrationForm'])->name('register');
// ✅ NEW route to explicitly start a fresh registration
Route::get('/register/start', [AuthController::class, 'startNewRegistration'])->name('register.start');

// These POST routes handle the submission of each step
Route::post('/register/step-1-details', [AuthController::class, 'processStep1Details'])->name('register.step1');
Route::post('/register/step-2-plan', [AuthController::class, 'processStep2Plan'])->name('register.step2');

// Payment processing routes
Route::post('/register/process-bank-transfer', [AuthController::class, 'processBankTransfer'])->name('register.bank');
Route::get('/register/process-card-payment', [AuthController::class, 'processCardPayment'])->name('register.card'); // Changed to GET for mock flow

// Mock Payment Gateway Callbacks
// Route::get('/register/payment/success', [AuthController::class, 'paymentSuccess'])->name('register.payment.success');
// Route::get('/register/payment/cancel', [AuthController::class, 'paymentCancel'])->name('register.payment.cancel');
// ✅ ADD THESE TWO NEW ROUTES FOR PAYHERE
Route::get('/register/payment/success', [AuthController::class, 'payhereSuccess'])->name('register.payment.success');
Route::get('/register/payment/cancel', [AuthController::class, 'paymentCancel'])->name('register.payment.cancel'); 

// Final submission route after payment is handled
Route::post('/register/finalize', [AuthController::class, 'finalizeRegistration'])->name('register.finalize');
Route::get('/register/back', [AuthController::class, 'goBack'])->name('register.back');

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('forgot-password', [AuthController::class, 'showForgotPasswordForm'])->name('password.request');
Route::post('forgot-password', [AuthController::class, 'sendPasswordResetOtp'])->name('password.send.otp');
Route::get('verify-otp', [AuthController::class, 'showOtpForm'])->name('password.otp.form');
Route::post('verify-otp', [AuthController::class, 'verifyOtpAndResetPassword'])->name('password.verify.otp');

// ✅ START: NEW DEDICATED GROUP FOR SECURITY SETTINGS
// These routes are outside the main group to avoid permission conflicts for new users.
// They are still protected by authentication and tenant checks.
Route::middleware(['tenant.auth.impersonate', 'tenant.impersonation', 'tenant.active'])->group(function () {
    Route::get('/security-settings', [ProfileController::class, 'showSecurityPage'])
        ->name('security-settings');

    Route::post('/update-password', [ProfileController::class, 'updatePassword'])
        ->name('update-password');
});
// ✅ END: NEW DEDICATED GROUP

// Protected Routes
// Route::middleware(['tenant.auth.impersonate', 'tenant.impersonation', 'tenant.active','prevent.impersonation.write'])->group(function () {
Route::middleware(['tenant.auth.impersonate', 'tenant.impersonation', 'tenant.active', 'prevent.impersonation.write', 'password.force-change'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/inventories', [InventoryController::class, 'index'])
    ->middleware('check.permission:inventory')
    ->name('inventories.index');

    Route::get('/inventories/create', [InventoryController::class, 'create'])
    ->middleware('check.permission:inventory')
    ->name('inventories.create');

    Route::post('/inventories', [InventoryController::class, 'store'])
    ->middleware('check.permission:inventory')
    ->name('inventories.store');

    Route::get('/inventories/{id}', [InventoryController::class, 'show'])
    ->middleware('check.permission:inventory')
    ->name('inventories.show');

    Route::get('/inventories/{id}/edit', [InventoryController::class, 'edit'])
    ->middleware('check.permission:inventory')
    ->name('inventories.edit');

    Route::put('/inventories/{id}', [InventoryController::class, 'update'])
    ->middleware('check.permission:inventory')
    ->name('inventories.update');

    Route::delete('/inventories', [InventoryController::class, 'destroy'])
    ->middleware('check.permission:inventory')
    ->name('inventories.destroy'); // batch delete

    Route::post('/inventories/update-status', [InventoryController::class, 'updateStatus'])
    ->middleware('check.permission:inventory')
    ->name('inventories.updateStatus');

    // NEW IMPORT ROUTES
    Route::post('/inventories/import/upload', [InventoryImportController::class, 'upload'])
        ->middleware('check.permission:inventory')
        ->name('inventories.import.upload');

    Route::post('/inventories/import/process', [InventoryImportController::class, 'process'])
        ->middleware('check.permission:inventory')
        ->name('inventories.import.process');

    Route::get('/customers', [CustomerController::class, 'index'])
    ->middleware('check.permission:customers')
    ->name('customers.index');

    Route::post('/customers', [CustomerController::class, 'store'])
    ->middleware('check.permission:customers')
    ->name('customers.store');

    Route::put('/customers/{id}', [CustomerController::class, 'update'])
    ->middleware('check.permission:customers')
    ->name('customers.update');

    Route::get('/form', [CustomerController::class, 'create'])
    ->middleware('check.permission:customers')
    ->name('customer.add'); // Add

    Route::get('/form/{id}/edit', [CustomerController::class, 'edit'])
    ->middleware('check.permission:customers')
    ->name('customer.edit'); // Edit

    Route::get('/customers/view/{id}', [CustomerController::class, 'show'])
    ->middleware('check.permission:customers')
    ->name('customer.view');

    Route::post('/customers/delete', [CustomerController::class, 'destroy'])
    ->middleware('check.permission:customers')
    ->name('customer.destroy');

    Route::post('/customers/toggle-status', [CustomerController::class, 'toggleStatus'])
    ->middleware('check.permission:customers')
    ->name('customer.toggleStatus');


    //nizka
    Route::get('/profile-settings', [ProfileController::class, 'showPage'])
    ->middleware('check.permission:setting')
    ->name('profile-settings');

    Route::post('/update-profile', [ProfileController::class, 'update'])
    ->middleware('check.permission:setting')
    ->name('update-profile');


    //system-settings
    Route::get('/settings/system', [SettingController::class, 'edit'])
    ->middleware('check.permission:setting')
    ->name('system-settings');

    Route::post('/settings/system', [SettingController::class, 'update'])
    ->middleware('check.permission:setting')
    ->name('system-settings.update');

    //data backup
    Route::post('/system-settings/backup', [SettingController::class, 'backup'])
    ->middleware('check.permission:setting')
    ->name('system-settings.backup');

    Route::post('/system-settings/restore', [SettingController::class, 'restore'])
    ->middleware('check.permission:setting')
    ->name('system-settings.restore');

    // Shop Profile Settings
    Route::get('/settings/shop-profile', [ProfileController::class, 'showShopProfilePage'])
    ->middleware('check.permission:setting')
    ->name('shop-profile-settings');

    Route::post('/settings/shop-profile', [ProfileController::class, 'updateShopProfile'])
    ->middleware('check.permission:setting')
    ->name('update-shop-profile');

    Route::get('/shop-logo', [ProfileController::class, 'getShopLogo'])
    ->middleware('check.permission:setting')
    ->name('shop.logo');

    //shehan
    Route::resource('suppliers', SupplierController::class)
    ->middleware('check.permission:supplier');

    Route::get('/suppliers/view/{id}', [SupplierController::class, 'show'])
    ->middleware('check.permission:supplier')
    ->name('suppliers.view');

    Route::get('/supplier', [SupplierController::class, 'index'])
    ->middleware('check.permission:supplier')
    ->name('supplier.index');

    Route::post('/suppliers/search', [SupplierController::class, 'search'])
    ->middleware('check.permission:supplier')
    ->name('suppliers.search');

    //altaf
    Route::get('/transaction', [TransactionController::class, 'index'])
    ->middleware('check.permission:transactions')
    ->name('transactions.index');

    Route::get('/stock-tracking', [StockController::class, 'index'])
    ->middleware('check.permission:stock-track')
    ->name('stock.tracking');

    Route::post('/stock/adjust', [StockController::class, 'adjust'])
    ->middleware('check.permission:stock-track')
    ->name('stock.adjust');

    //billing
    Route::get('/invoices/generate', [InvoiceController::class, 'generate'])
    ->middleware('check.permission:billing')

    ->name('invoices.generate');

    Route::get('/billing-history', function () {
        return view('pages.billing-history');
    })
    ->middleware('check.permission:billing')
    ->name('billing.history');

    Route::get('/billing-history', [InvoiceController::class, 'billingHistory'])
    ->middleware('check.permission:billing')
    ->name('invoices.billingHistory');

    Route::get('/search/customers', [CustomerController::class, 'search'])
    ->middleware('check.permission:billing');
    

    Route::get('/search/items', [InventoryController::class, 'search'])
    ->middleware('check.permission:billing');

    Route::post('/invoices', [InvoiceController::class, 'store'])
    ->middleware('check.permission:billing')
    ->name('invoices.store');

    Route::get('/invoices/{id}', [InvoiceController::class, 'show'])
    ->middleware('check.permission:billing')
    ->name('invoices.show');

    Route::get('/invoices', [InvoiceController::class, 'index'])
    ->middleware('check.permission:billing')
    ->name('invoices.index');

    Route::get('/draft-invoices', [InvoiceController::class, 'draftindex'])
    ->middleware('check.permission:billing')
    ->name('draft-invoices.index');

    Route::get('/draft-invoices/{id}', [InvoiceController::class, 'draftshow'])
    ->middleware('check.permission:billing')
    ->name('invoices-draft.show');

    Route::delete('/invoices/delete', [InvoiceController::class, 'deleteInvoices'])
    ->middleware('check.permission:billing')
    ->name('invoices.delete');

    // Show billing blade with draft data prefilled
    Route::get('/drafts/{id}/edit', [InvoiceController::class, 'editDraft'])
    ->middleware('check.permission:billing')
    ->name('invoices-drafts.edit');

    // Save updated draft
    Route::post('/drafts/{id}/update', [InvoiceController::class, 'update'])
    ->middleware('check.permission:billing')
    ->name('invoices-drafts.update');

    //auto-fill user details for bill preparer 
    Route::get('/profile', [ProfileController::class, 'show']); // Returns JSON


    //Purchase

    // ADD THIS NEW ROUTE FOR SHOWING THE PURCHASE FORM
    Route::get('/purchase', [PurchaseController::class, 'create'])
    ->middleware('check.permission:purchase') // Use your purchase permission
    ->name('purchase.generate');


    Route::get('/purchase/history', [PurchaseController::class, 'history'])
    ->middleware('check.permission:purchase')
    ->name('purchase.history');

    Route::delete('/purchase/delete-multiple', [PurchaseController::class, 'bulkDelete'])
    ->middleware('check.permission:purchase')
    ->name('purchase.bulkDelete');

    Route::get('/purchase/preview/{id}', [PurchaseController::class, 'preview'])
    ->middleware('check.permission:purchase')
    ->name('purchase.preview');

    Route::get('/purchase/{id}/edit', [PurchaseController::class, 'edit'])
    ->middleware('check.permission:purchase')
    ->name('purchase.edit');

    Route::put('/purchase/{id}', [PurchaseController::class, 'update'])
    ->middleware('check.permission:purchase')
    ->name('purchase.update');

    Route::get('/search/suppliers', [SupplierController::class, 'liveSearch'])
    ->middleware('check.permission:purchase')
    ->name('suppliers.live-search');

    Route::post('/purchase/store', [PurchaseController::class, 'store'])
    ->middleware('check.permission:purchase')
    ->name('purchase.store');

    //shehan -Accounts
    Route::get('/account', function () {
        return view('pages.accounts');
    })
    ->middleware('check.permission:accounts')
    ->name('accounts');

    // NEW: Route for the Bank Summary page
    Route::get('/bank-summary', [AccountingController::class, 'bankSummary'])
    ->middleware('check.permission:bank') // Use the 'accounts' permission
    ->name('bank.summary');
    

    Route::post('/bank-accounts', [BankAccountController::class, 'store'])
    ->middleware('check.permission:bank')
    ->name('bank-accounts.store');


    // Bank Transactions
    Route::post('/bank-transactions', [BankTransactionController::class, 'store'])
    ->middleware('check.permission:bank')
    ->name('bank-transactions.store');

    Route::put('/bank-transactions/{transaction}', [BankTransactionController::class, 'update'])
    ->middleware('check.permission:bank')
    ->name('bank-transactions.update');

    // Expenses
    // UPDATED: Route for the Expense Summary page
    Route::get('/expenses', [AccountingController::class, 'expenseSummary'])
    ->middleware('check.permission:expense')
    ->name('expenses.summary'); // Renamed for clarity

    Route::post('/expenses', [ExpenseController::class, 'store'])
    ->middleware('check.permission:expense')
    ->name('expenses.store');
    
    Route::put('/expenses/{expense}', [ExpenseController::class, 'update'])
    ->middleware('check.permission:expense')
    ->name('expenses.update');

    Route::post('/expenses/categories', [ExpenseController::class, 'storeCategory'])
    ->middleware('check.permission:expense')
    ->name('expenses.categories.store');

    Route::delete('/expenses/categories/{id}', [ExpenseController::class, 'deleteCategory'])
    ->middleware('check.permission:expense')
    ->name('expenses.categories.delete');

    
    // Settlement Routes
    Route::get('/settlements/customers', [SettlementController::class, 'showCustomerSettlement'])
    ->middleware('check.permission:customers')
    ->name('settlements.customers.show');

    Route::get('/settlements/suppliers', [SettlementController::class, 'showSupplierSettlement'])
    ->middleware('check.permission:supplier')
    ->name('settlements.suppliers.show');

    Route::post('/settlements/pay', [SettlementController::class, 'processPayment'])->name('settlements.pay');


    //reports
    Route::prefix('reports')->name('reports.')->group(function() {
        //export routes
        Route::get('stock/export', [ReportExportController::class, 'exportStock'])->name('stock.export');
        Route::get('stock/item/{inventory}/export', [ReportExportController::class, 'exportStockItem'])->name('stock.item.export');

        Route::get('sales/export', [ReportExportController::class, 'exportSales'])->name('sales.export'); // ✅ ADD THIS LINE   
        Route::get('purchase/export', [ReportExportController::class, 'exportPurchase'])->name('purchase.export'); // ✅ ADD THIS LINE

        Route::get('expenses/export', [ReportExportController::class, 'exportExpenses'])->name('expenses.export'); // ✅ ADD THIS LINE
        
        // Main Stock Report
        Route::get('stock', [ReportController::class, 'stock'])
        ->middleware('check.permission:reports')
        ->name('stock');

        // Item-Specific Stock Report (uses Route-Model Binding)
        Route::get('stock/{inventory}', [ReportController::class, 'stockItem'])
        ->middleware('check.permission:reports')
        ->name('stock.item');

        // --- NEW SALES REPORT ROUTE ---
        Route::get('sales', [ReportController::class, 'sales'])
         ->middleware('check.permission:reports')
        ->name('sales');

        // --- NEW PURCHASE REPORT ROUTE ---
        Route::get('purchase', [ReportController::class, 'purchase'])
        ->middleware('check.permission:reports')
        ->name('purchase');

        Route::get('expenses', [ReportController::class, 'expenses'])
        ->middleware('check.permission:reports')
        ->name('expenses');

        Route::get('transactions',  function () {
            return view('reports.transactions');
        })
        ->middleware('check.permission:reports')
        ->name('transactions');

        Route::get('transactions', [ReportController::class, 'transactions'])
        ->middleware('check.permission:reports')
        ->name('transactions');

        // --- EXPORT ROUTES (handled by ReportExportController) ---
        Route::get('transactions/export', [ReportExportController::class, 'exportTransactions'])->name('transactions.export');
    });

    Route::post('tenant/announcements/{announcement}/mark-read', [AnnouncementReadController::class, 'markRead'])
    ->name('tenant.announcements.mark-read');

    Route::get('/notifications', [TenantNotificationController::class, 'index'])->name('tenant.notifications.index');

    //support tickets
    Route::post('/support/send', [SupportController::class, 'store'])->name('tenant.support.store');

    Route::get('/invoices/{invoice}/edit', [App\Http\Controllers\InvoiceController::class, 'edit'])
    ->middleware('check.permission:billing')
    ->name('invoices.edit');

    Route::put('/invoices/{invoice}', [App\Http\Controllers\InvoiceController::class, 'updateInvoice'])
    ->middleware('check.permission:billing')
    ->name('invoices.update');

    Route::get('/purchase/{order}/edit-final', [App\Http\Controllers\PurchaseController::class, 'editFinal'])
    ->middleware('check.permission:purchase')
    ->name('purchase.editFinal');

    Route::put('/purchase/{order}/update-final', [App\Http\Controllers\PurchaseController::class, 'updateFinal'])
    ->middleware('check.permission:purchase')
    ->name('purchase.updateFinal');

    
    Route::put('/purchase/{order}/update-payment', [PurchaseController::class, 'updateGrnPayment'])
    ->middleware('check.permission:purchase')
    ->name('purchase.updateGrnPayment');

    // ===================================================================
    //                  PROCUREMENT ROUTES (Correctly Ordered)
    // ===================================================================

    Route::get('/grns/for-supplier/{supplier}', [GrnController::class, 'getForSupplier'])->middleware('check.permission:purchase')->name('grns.forSupplier');

    // --- Purchase Order Routes ---
    Route::get('/procurement/purchase-orders/create', [PurchaseOrderController::class, 'create'])->middleware('check.permission:purchase')->name('purchase-orders.create');
    Route::get('/procurement/purchase-orders/search', [PurchaseOrderController::class, 'search'])->middleware('check.permission:purchase')->name('purchase-orders.search');
    Route::post('/procurement/purchase-orders', [PurchaseOrderController::class, 'store'])->middleware('check.permission:purchase')->name('purchase-orders.store');
    Route::get('/procurement/purchase-orders/json/{purchaseOrder}', [PurchaseOrderController::class, 'showJson'])->middleware('check.permission:purchase')->name('purchase-orders.showJson');
    Route::get('/procurement/purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'show'])->middleware('check.permission:purchase')->name('purchase-orders.show');
    Route::get('/procurement/purchase-orders/{purchaseOrder}/edit', [PurchaseOrderController::class, 'edit'])->middleware('check.permission:purchase')->name('purchase-orders.edit');
    Route::put('/procurement/purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'update'])->middleware('check.permission:purchase')->name('purchase-orders.update');

    // --- GRN (Goods Received Note) Routes ---
    // ✅ FIX: Moved specific routes BEFORE the wildcard routes to prevent conflicts.
    Route::get('/procurement/grn/create', [PurchaseOrderController::class, 'createGrn'])->middleware('check.permission:purchase')->name('grns.create');
    Route::get('/procurement/grn/search-for-invoice', [GrnController::class, 'searchForInvoice'])->middleware('check.permission:purchase')->name('grns.searchForInvoice');

    // Wildcard routes are now last, as they should be.
    Route::post('/procurement/grn', [GrnController::class, 'store'])->middleware('check.permission:purchase')->name('grns.store');
    Route::get('/procurement/grn/{grn}', [GrnController::class, 'show'])->middleware('check.permission:purchase')->name('grns.show');
    Route::get('/procurement/grn/{grn}/edit', [GrnController::class, 'edit'])->middleware('check.permission:purchase')->name('grns.edit');
    Route::put('/procurement/grn/{grn}', [GrnController::class, 'update'])->middleware('check.permission:purchase')->name('grns.update');

    // --- Goods Return Routes ---
    Route::get('/procurement/goods-return/create/{grn}', [GoodsReturnController::class, 'create'])->middleware('check.permission:purchase')->name('goods-returns.create');
    Route::post('/procurement/goods-return', [GoodsReturnController::class, 'store'])->middleware('check.permission:purchase')->name('goods-returns.store');
    Route::get('/procurement/goods-return/{goodsReturn}', [GoodsReturnController::class, 'show'])->middleware('check.permission:purchase')->name('goods-returns.show');
    
    // --- General Procurement History Route ---
    Route::get('/procurement/history', [PurchaseOrderController::class, 'index'])->middleware('check.permission:purchase')->name('procurement.history');

});

Route::get('/customers/image/{id}', function ($id) {
    $customer = \App\Models\Customer::findOrFail($id);

    if ($customer->image) {
        return response($customer->image)
            ->header('Content-Type', 'image/jpeg'); // adjust to image/png if needed
    }

    abort(404);
})
// ->middleware('auth')
->name('customers.image');

Route::get('/inventories/image/{id}', function ($id) {
    $inventory = \App\Models\Inventory::findOrFail($id);

    if ($inventory->image) {
        return response($inventory->image)
            ->header('Content-Type', 'image/jpeg'); // Change to png/webp if needed
    }

    abort(404);
})
// ->middleware('auth')
->name('inventories.image');

Route::get('/user/image/{id}', function ($id) {
    $user = \App\Models\User::findOrFail($id);

    if ($user->profile_image) {
        return response($user->profile_image)
            ->header('Content-Type', 'image/jpeg'); // adjust if needed
    }

    abort(404);
})->name('user.profile.image');


//subadmins
// Route::middleware(['auth'])->group(function () {
// Route::middleware(['auth', 'tenant.impersonation', 'tenant.active'])->group(function () {
Route::middleware(['tenant.auth.impersonate', 'tenant.impersonation', 'tenant.active','prevent.impersonation.write'])->group(function () {


     // ✅ Apply the new middleware to the entire group
    Route::middleware('subadmin.access')->group(function () {
        Route::get('/subadmins', [SubAdminController::class, 'index'])->name('subadmins.index');
        Route::get('/subadmins/create', [SubAdminController::class, 'create'])->name('subadmins.create');
        Route::post('/subadmins', [SubAdminController::class, 'store'])->name('subadmins.store');
        Route::get('/subadmins/{id}/edit', [SubAdminController::class, 'edit'])->name('subadmins.edit');
        Route::put('/subadmins/{id}', [SubAdminController::class, 'update'])->name('subadmins.update');
        Route::delete('/subadmins/{id}', [SubAdminController::class, 'destroy'])->name('subadmins.destroy');
    });

});

// Route::get('/search', [SearchController::class, 'search'])->name('global.search');

// --- Main Admin Routes ---
Route::prefix('admin')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLoginForm'])->name('admin.login');
    Route::post('/login', [AdminAuthController::class, 'login']);
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');
    // Route::middleware('auth:admin')->group(function () {
    Route::middleware(['web', 'admin.auth'])->group(function () {

        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');

        
         // ✅ New Routes: Tenant Requests Approvals
        Route::get('/tenant-requests', [TenantRequestController::class, 'index'])->name('admin.tenant-requests');
        Route::post('/tenant-requests/{id}/approve', [TenantRequestController::class, 'approve'])->name('admin.tenant-requests.approve');
        Route::post('/tenant-requests/{id}/reject', [TenantRequestController::class, 'reject'])->name('admin.tenant-requests.reject');

        
        Route::get('/tenants', [TenantManagementController::class, 'index'])->name('admin.tenants');
        Route::post('/access-tenant', [TenantManagementController::class, 'access'])
        ->name('admin.access-tenant');

        Route::get('/exit-tenant', [TenantManagementController::class, 'clearImpersonation'])
        ->name('admin.exit-tenant');
        Route::post('/suspend-tenant', [TenantManagementController::class, 'suspendTenant'])->name('admin.suspend-tenant');
        Route::post('/resume-tenant', [TenantManagementController::class, 'resumeTenant'])->name('admin.resume-tenant');

        Route::get('/notifications', [NotificationController::class, 'index'])->name('admin.notifications');
        Route::post('/notifications/read/{id}', [NotificationController::class, 'markAsRead'])->name('admin.notifications.read');
        Route::get('/notifications/unread-count', function () {
            return response()->json(['count' => Notification::where('is_read', false)->count()]);
        });

        Route::get('/settings', [AdminSettingsController::class, 'index'])->name('admin.settings');
        Route::post('/settings/update-profile', [AdminSettingsController::class, 'updateProfile'])->name('admin.settings.updateProfile');
        Route::post('/settings/update-password', [AdminSettingsController::class, 'updatePassword'])->name('admin.settings.updatePassword');
        Route::post('/settings/payment', [AdminSettingsController::class, 'updatePaymentSettings'])->name('admin.settings.payment.update');

        // Super admin backup/restore
        Route::post('/settings/backup', [SystemBackupController::class, 'fullBackup'])->name('settings.backup');
        Route::post('/settings/restore', [SystemBackupController::class, 'restore'])->name('settings.restore');

        Route::post('/settings/toggle-auto-backup', [SystemBackupController::class, 'toggleAutoBackup'])->name('settings.toggleAutoBackup');

        Route::post('/settings/app', [AdminSettingsController::class, 'updateAppSettings'])->name('admin.settings.updateApp');

        Route::resource('announcements', \App\Http\Controllers\SuperAdmin\AnnouncementController::class)
        ->except(['show']);

        //packages
        Route::get('packages', [PackageController::class, 'index'])->name('admin.packages.index');
        Route::post('packages', [PackageController::class, 'store'])->name('admin.packages.store');
        Route::get('packages/{package}/json', [PackageController::class, 'showJson'])->name('admin.packages.show.json');
        Route::put('packages/{package}', [PackageController::class, 'update'])->name('admin.packages.update');
        Route::post('/tenants/{tenant}/switch-plan', [TenantManagementController::class, 'switchPlan'])->name('admin.tenants.switch-plan');

        //support tickets
        Route::get('/support-tickets', [App\Http\Controllers\SuperAdmin\SupportTicketController::class, 'index'])->name('admin.support-tickets.index');
        Route::get('/support-tickets/{ticket}/json', [App\Http\Controllers\SuperAdmin\SupportTicketController::class, 'show'])->name('admin.support-tickets.show');
        Route::post('/support-tickets/{ticket}/close', [App\Http\Controllers\SuperAdmin\SupportTicketController::class, 'close'])->name('admin.support-tickets.close');

        //bank-details
        // Route::resource('bank-details', BankDetailsController::class)->except(['show']);
        Route::get('bank-details', [BankDetailsController::class, 'index'])->name('admin.bank-details.index');
        Route::post('bank-details', [BankDetailsController::class, 'store'])->name('admin.bank-details.store');
        Route::put('bank-details/{bank_detail}', [BankDetailsController::class, 'update'])->name('admin.bank-details.update');
        Route::delete('bank-details/{bank_detail}', [BankDetailsController::class, 'destroy'])->name('admin.bank-details.destroy');

        /**
         * 
         * This route will handle viewing the payment slip.
         * The {payment} parameter uses route model binding to automatically fetch the Payment model.
         */
        Route::get('/payment-slip/{payment}', [FileViewController::class, 'showPaymentSlip'])->name('admin.payment-slip.show');



    });
});

// ✅ ADD THIS TEMPORARY DEBUG ROUTE
Route::get('/debug-php-info', function () {
    // This function prints out all information about the currently running PHP environment.
    // It is the ultimate source of truth for your server's configuration.
    phpinfo();
});
