<?php

namespace App\Providers;

use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use App\Http\View\Composers\GlobalAppSettingsComposer; // ✅ IMPORT
use Illuminate\Support\Facades\Auth;
use App\Models\Announcement;
use App\Models\ShopProfile;

class ViewServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // ✅ REGISTER THE COMPOSER
        View::composer(
            ['auth.login', 'auth.register', 'admin.login','auth.forgot-password','auth.verify-otp','layouts.app','layouts.admin','layouts.auth'], // The views to target
            GlobalAppSettingsComposer::class
        );

         // --- ✅ NEW COMPOSER FOR THE PRINT HEADER ---
        // This logic is specifically for the print header partial.
        // It will not interfere with any other part of your application.
        View::composer('partials._print-header', function ($view) {
            
            $shopProfile = null;
            $tenant = null;

            // This logic works for ANY authenticated user (tenant admin or subadmin).
            if (Auth::check()) {
                // Get the user's tenant relationship.
                $tenant = Auth::user()->tenant;
                
                // If a tenant context exists, fetch their shop profile using the tenant_id.
                if ($tenant) {
                    // This assumes you have a `ShopProfile` model.
                    $shopProfile = ShopProfile::where('tenant_id', $tenant->tenant_id)->first();

                    // ✅ FIX 2: The query is simplified.
                    // Because you use a `HasTenantScope` trait, you don't need the `where()` clause.
                    // The scope automatically adds `where('tenant_id', ...)`.
                    // $shopProfile = ShopProfile::first();
                }
            }

            // Attach the fetched data to the partial. 
            // The variables $shopProfile and $tenant will now be available inside `_print-header.blade.php`.
            $view->with('shopProfile', $shopProfile)->with('tenant', $tenant);
        });
    
        // ✅ REVISED ANNOUNCEMENT COMPOSER
        View::composer('partials._announcements', function ($view) {
            $announcements = collect(); // Default to an empty collection

            // Only fetch announcements if a user is logged in and has a tenant_id
            if (Auth::check() && Auth::user()->tenant_id) {
                $user = Auth::user();

                $announcements = Announcement::visibleGlobally()
                    // Eager load the 'reads' relationship, but ONLY for the current user.
                    // This is highly efficient and prevents loading unnecessary data.
                    ->with(['reads' => function ($query) use ($user) {
                        $query->where('tenant_id', $user->tenant_id)
                              ->where('user_id', $user->id);
                    }])
                    ->orderBy('created_at', 'desc')
                    ->get();
            }

            // The view now gets announcements with their read status already attached.
            $view->with('announcements', $announcements);
        });

       
    }
}
