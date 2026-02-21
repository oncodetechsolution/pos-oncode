<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;
use Illuminate\Auth\AuthenticationException;

class Handler extends ExceptionHandler
{
    // ... other methods and properties

    // protected function unauthenticated($request, AuthenticationException $exception)
    // {
        
        
    //     if ($request->expectsJson()) {
    //         return response()->json(['message' => 'Unauthenticated.'], 401);
    //     }

    //     $guard = $exception->guards()[0] ?? null;
    //     Log::info('Unauthenticated guard:', ['guard' => $guard]);


    //     switch ($guard) {
    //         case 'admin':
    //             $loginRoute = route('admin.login');
    //             break;
    //         default:
    //             $loginRoute = route('login'); // tenant / subadmin
    //             break;
    //     }

    //     return redirect()->guest($loginRoute);
    // }

    protected function unauthenticated($request, AuthenticationException $exception)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $guard = $exception->guards()[0] ?? null;

        // Fallback based on route prefix
        if (!$guard && $request->is('admin/*')) {
            $guard = 'admin';
        }

        switch ($guard) {
            case 'admin':
                $loginRoute = route('admin.login');
                break;
            default:
                $loginRoute = route('login'); // tenant/subadmin
                break;
        }

        return redirect()->guest($loginRoute);
    }

}
