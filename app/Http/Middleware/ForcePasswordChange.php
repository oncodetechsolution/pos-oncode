<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForcePasswordChange
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check if the user is authenticated and is required to change their password.
        if (auth()->check() && auth()->user()->password_change_required) {
            
            // Allow access ONLY to the security settings page, the update action, and logout.
            // This prevents an infinite redirect loop.
            if ($request->routeIs('security-settings') || $request->routeIs('update-password') || $request->routeIs('logout')) {
                return $next($request);
            }

            // For all other routes, redirect to the security settings page.
            return redirect()->route('security-settings')
                             ->with('warning', 'Please update your temporary password before continuing.');
        }

        return $next($request);
    }
}