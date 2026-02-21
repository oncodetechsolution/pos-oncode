<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Auth;
use App\Auth\AdminUserProvider;
use App\Auth\AdminUser;
use Illuminate\Contracts\Auth\Authenticatable;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use App\Models\User;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        
        // View::composer('*', function ($view) {
        //     try {
        //         $authUser = auth()->check() ? auth()->user() : null;
                
        //         if (!$authUser && session()->has('impersonated_tenant_id')) {
        //             $authUser = new class extends User {
        //                 public function getAttribute($key)
        //                 {
        //                     return match ($key) {
        //                         'id' => 0,
        //                         'name' => session('impersonated_tenant_name', 'Impersonated Tenant'),
        //                         'email' => 'impersonating@tenant.com',
        //                         'role' => 'admin',
        //                         'profile_image' => null,
        //                         default => null
        //                     };
        //                 }

        //                 public function hasPermission($permission)
        //                 {
        //                     return true; // allow all
        //                 }

        //                 public function isAdmin()
        //                 {
        //                     return true;
        //                 }
        //             };
        //         }


        //         $view->with('authUser', $authUser);
        //     } catch (\Throwable $e) {
        //         $view->with('authUser', null);
        //     }

        //     $view->with('authAdmin', Auth::guard('admin')->user());
        // });

        View::composer('*', function ($view) {
            try {
                $authUser = auth()->check() ? auth()->user() : null;
                
                if (!$authUser && session()->has('impersonated_tenant_id')) {
                    
                    // This is your anonymous class that extends the User model
                    $authUser = new class extends User {
                        // The getAttribute method is a clever way to handle properties. It's fine.
                        public function getAttribute($key)
                        {
                            return match ($key) {
                                'id' => 0,
                                'name' => session('impersonated_tenant_name', 'Impersonated Tenant'),
                                'email' => 'impersonating@tenant.com',
                                'role' => 'admin',
                                'profile_image' => null,
                                default => null
                            };
                        }

                        // This method is fine as it already matches the parent's bool return type.
                        public function hasPermission($permission): bool
                        {
                            return true; // allow all during impersonation
                        }

                        // ✅ THE FIX: Added the `: bool` return type to match the parent User model.
                        public function isAdmin(): bool
                        {
                            return true; // During impersonation, we act as the admin.
                        }
                        
                        // ✅ BEST PRACTICE: Also add matching return types for other overridden methods.
                        public function isSubAdmin(): bool
                        {
                            return false; // Cannot be a sub-admin while impersonating as an admin.
                        }

                        public function canManageSubAdmins(): bool
                        {
                            // Super-admin should always be able to see this link during impersonation.
                            return true;
                        }
                    };
                }

                $view->with('authUser', $authUser);

            } catch (\Throwable $e) {
                // It's good practice to log the error here to know if something goes wrong.
                \Illuminate\Support\Facades\Log::error('AppServiceProvider View Composer Error: ' . $e->getMessage());
                $view->with('authUser', null);
            }

            $view->with('authAdmin', Auth::guard('admin')->user());
        });


      
        //backup
        $backupPath = storage_path('app/backups');

        if (!File::exists($backupPath)) {
            File::makeDirectory($backupPath, 0775, true);
        }

        // Ensure correct permissions even if folder already exists
        File::chmod($backupPath, 0775);

        // Ensure auto backup folder exists
        $autoBackupPath = storage_path('app/backups/auto');
        if (!File::exists($autoBackupPath)) {
            File::makeDirectory($autoBackupPath, 0775, true);
        }
        File::chmod($autoBackupPath, 0775);
                
        
    }

}
