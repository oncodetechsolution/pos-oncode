<?php

use App\Models\SuperAdminSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth;
use App\Models\ShopProfile;

if (!function_exists('app_settings')) {
    /**
     * Get the super admin's global application settings.
     *
     * This function fetches the single row of settings from the super_admin_settings table.
     * To improve performance, it caches the result for 60 minutes. This means
     * the database is only queried once per hour for these settings, not on every page load.
     *
     * @return \App\Models\SuperAdminSetting|null
     */
    function app_settings() {
        return Cache::remember('super_admin_settings_text', 60 * 60, function () {
            // Fetch all columns EXCEPT the 'app_logo'
            return SuperAdminSetting::select('id', 'app_name', 'app_phone', 'app_email')->first();
        });
    }
}
if (!function_exists('app_logo_exists')) {
    /**
     * Quickly check if a global app logo has been set.
     *
     * This is also cached for performance. It avoids fetching the actual logo data
     * just to see if it's there.
     *
     * @return bool
     */
    function app_logo_exists() {
        return Cache::remember('super_admin_app_logo_exists', 60 * 60, function () {
            // Check if the 'app_logo' column is not null for the first record.
            return SuperAdminSetting::whereNotNull('app_logo')->exists();
        });
    }
}

if (! function_exists('get_current_tenant_profile')) {
    /**
     * Fetches the shop profile for the currently authenticated tenant.
     * This function can be called from any Blade file.
     *
     * @return \App\Models\ShopProfile|null
     */
    function get_current_tenant_profile()
    {
        // Use a static variable to cache the result for a single request.
        // This prevents hitting the database multiple times on the same page load.
        static $profile = null;
        
        if ($profile === null) {
            if (Auth::check()) {
                $tenantId = Auth::user()->tenant_id;
                $profile = ShopProfile::where('tenant_id', $tenantId)->first();
            }
        }

        return $profile;
    }
}