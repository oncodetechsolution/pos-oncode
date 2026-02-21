<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Auth;

class ImpersonateTenant
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    
    public function handle($request, Closure $next)
    {
        if (session()->has('impersonated_tenant_id')) {
            app()->instance('tenant_id', session('impersonated_tenant_id'));
            // ✅ Inject tenant context — impersonation active
            return $next($request);
        }

        // 🟥 No impersonation session — normal tenant must be logged in
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        // Set tenant context for real user
        app()->instance('tenant_id', auth()->user()->tenant_id);

        return $next($request);
    }

}
