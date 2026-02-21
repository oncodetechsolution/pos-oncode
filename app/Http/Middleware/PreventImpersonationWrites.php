<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreventImpersonationWrites
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next)
    {
        if (
            session()->has('impersonation_mode') &&
            session()->has('impersonated_tenant_id') &&
            !auth()->check() &&   // true impersonation
            in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'])
        ) {
            abort(403, 'You cannot perform write operations during impersonation.');
        }

        return $next($request);
    }
}
