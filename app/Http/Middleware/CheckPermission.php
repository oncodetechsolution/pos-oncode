<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    
    // public function handle(Request $request, Closure $next, $module)
    // {
    //     // ✅ If impersonation mode is active, allow all access
    //     if (session()->has('impersonated_tenant_id') && session()->has('impersonation_mode')) {
    //         return $next($request);
    //     }

    //     $user = auth()->user();

    //     // ✅ Allow system admins unrestricted access
    //     if ($user && $user->role === 'admin') {
    //         return $next($request);
    //     }

    //     // ✅ Check permission for subadmins
    //     if ($user && $user->hasPermission($module)) {
    //         return $next($request);
    //     }

    //     // ❌ Deny access if no permission
    //     abort(403, 'Access Denied');
    // }

    public function handle(Request $request, Closure $next, $module): Response
    {
        // 1. Get the authenticated user.
        $user = auth()->user();

        // 2. If no user is logged in, deny access (should be caught by auth middleware first, but good practice).
        if (!$user) {
            abort(403, 'Access Denied');
        }

        // 3. If the super-admin is impersonating a tenant, allow full access for diagnostic purposes.
        if (session()->has('impersonated_tenant_id')) {
            return $next($request);
        }

        // 4. ✅ THE FIX: Use the universal `hasPermission` method for EVERYONE.
        // This method is smart enough to check permissions correctly for both 'admin' and 'subadmin' roles
        // based on the logic we defined in the User model.
        if ($user->hasPermission($module)) {
            return $next($request);
        }

        // 5. If the user does not have permission, deny access.
        abort(403, 'ACCESS DENIED. You do not have permission to access this feature.');
    }


}
