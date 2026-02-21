<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckSubAdminAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        if ($user && $user->canManageSubAdmins()) {
            return $next($request);
        }

        abort(403, 'ACCESS DENIED. Your current plan does not include Sub-Admin management.');
    }
}
