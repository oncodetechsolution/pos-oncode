<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\View;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class SetTenantCurrency
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */

     //working setcurrency before imporsonation
    // public function handle($request, Closure $next)
    // {
    //     if (Auth::check()) {
    //         $tenantId = Auth::user()->tenant_id;

    //         if ($tenantId) {
    //             $setting = SystemSetting::where('tenant_id', $tenantId)->first();

    //             $currencyCode = $setting->currency ?? 'LKR';

    //             $currencySymbols = [
    //                 'LKR' => 'Rs',
    //                 'USD' => '$',
    //                 'EUR' => '€',
    //                 'GBP' => '£',
    //                 'INR' => '₹',
    //                 'JPY' => '¥',
    //             ];

    //             $currencyRates = [
    //                 'LKR' => 1,
    //                 'USD' => 0.0031,
    //                 'EUR' => 0.0029,
    //                 'GBP' => 0.0025,
    //                 'INR' => 0.26,
    //                 'JPY' => 0.49,
    //             ];

    //             View::share('currencySymbol', $currencySymbols[$currencyCode] ?? 'Rs');
    //             View::share('currencyRate', $currencyRates[$currencyCode] ?? 1);
    //             View::share('currencyCode', $currencyCode);
    //             View::share('baseCurrency', 'LKR');
    //         }
    //     }

    //     return $next($request);
    // }

    
    public function handle($request, Closure $next)
    {
        $tenantId = null;

        if (Auth::check()) {
            $tenantId = Auth::user()->tenant_id;
        } elseif (Session::has('impersonated_tenant_id')) {
            $tenantId = Session::get('impersonated_tenant_id');
        }

        if ($tenantId) {
            $setting = \App\Models\SystemSetting::where('tenant_id', $tenantId)->first();

            $currencyCode = $setting->currency ?? 'LKR';

            $currencySymbols = [
                'LKR' => 'Rs',
                'USD' => '$',
                'EUR' => '€',
                'GBP' => '£',
                'INR' => '₹',
                'JPY' => '¥',
            ];

            $currencyRates = [
                'LKR' => 1,
                'USD' => 0.0031,
                'EUR' => 0.0029,
                'GBP' => 0.0025,
                'INR' => 0.26,
                'JPY' => 0.49,
            ];

            view()->share('currencySymbol', $currencySymbols[$currencyCode] ?? 'Rs');
            view()->share('currencyRate', $currencyRates[$currencyCode] ?? 1);
            view()->share('currencyCode', $currencyCode);
            view()->share('baseCurrency', 'LKR');
        }

        return $next($request);
    }


}
