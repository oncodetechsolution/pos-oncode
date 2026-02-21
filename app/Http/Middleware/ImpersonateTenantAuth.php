<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Session;

class ImpersonateTenantAuth
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next)
    {
        // If user is authenticated (subadmin/tenant), allow
        if (auth()->check()) {
            return $next($request);
        }

        // If impersonation session exists, allow
        if (Session::has('impersonated_tenant_id') && Session::has('impersonation_mode')) {
            \Log::info('✅ Access granted via impersonation');
            return $next($request);
        }

        \Log::warning('⛔ Access denied: No auth or impersonation');
        return redirect()->route('login');
    }
}
