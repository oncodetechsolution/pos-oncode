<?php

namespace App\Http\View\Composers;

use Illuminate\View\View;
use App\Models\SuperAdminSetting;
use Illuminate\Support\Facades\Cache;

class GlobalAppSettingsComposer
{
    protected $settings;

    /**
     * Create a new profile composer.
     */
    public function __construct()
    {
        // Use the same caching logic from our helper for performance.
        $this->settings = Cache::remember('super_admin_settings_text', 60 * 60, function () {
            return SuperAdminSetting::select('id', 'app_name', 'app_phone', 'app_email')->first();
        });
    }

    /**
     * Bind data to the view.
     */
    public function compose(View $view): void
    {
        $view->with('appSettings', $this->settings);
    }
}