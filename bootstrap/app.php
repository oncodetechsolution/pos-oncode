<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\CheckPermission; // ✅ Import your middleware
use App\Http\Middleware\SetTenantCurrency; // ✅ Add this line
use App\Http\Middleware\ImpersonateTenant;
use App\Http\Middleware\ImpersonateTenantAuth;
use App\Http\Middleware\VerifyTenantIsActive; // ✅ Import here
use App\Http\Middleware\PreventImpersonationWrites;
use App\Http\Middleware\RedirectIfNotAdmin;
use App\Http\Middleware\ForcePasswordChange; // <-- Add this import
use App\Http\Middleware\CheckSubAdminAccess;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        
        // ✅ APPEND (don’t replace) your middleware to the default 'web' group
        //working one before impersonation
        $middleware->appendToGroup('web', SetTenantCurrency::class);
       


        // ✅ Register route middleware
        $middleware->alias([
            'check.permission' => CheckPermission::class,
            'tenant.impersonation' => ImpersonateTenant::class, 
            'tenant.auth.impersonate' => ImpersonateTenantAuth::class, 
            'tenant.active' => VerifyTenantIsActive::class, 
            'prevent.impersonation.write' => PreventImpersonationWrites::class,
            'admin.auth' => RedirectIfNotAdmin::class, // ✅ Add this line
             // ✅ ADD THIS LINE
            'password.force-change' => ForcePasswordChange::class,
            'subadmin.access' => CheckSubAdminAccess::class,


        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
