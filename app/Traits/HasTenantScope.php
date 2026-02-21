<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\App;

trait HasTenantScope
{
    
    protected static function bootHasTenantScope()
    {
        //perfectly working before impersonnation

        // Prevent running in console or before login
        // if (App::runningInConsole() || !Auth::check()) {
        //     return;
        // }

        // // Apply global tenant_id filter on queries
        // static::addGlobalScope('tenant', function (Builder $builder) {
        //     if (Auth::user()?->tenant_id) {
        //         $builder->where('tenant_id', Auth::user()->tenant_id);
        //     }
        // });

        // // On creating, auto-assign tenant_id and check tenant-scoped uniqueness
        // static::creating(function (Model $model) {
        //     if (!isset($model->tenant_id) && Auth::user()?->tenant_id) {
        //         $model->tenant_id = Auth::user()->tenant_id;
        //     }

        //     // Tenant scoped unique fields — define in your model as static property
        //     $uniqueFields = property_exists($model, 'tenantUnique') ? $model::$tenantUnique : [];

        //     foreach ($uniqueFields as $field) {
        //         if ($model->$field === null) {
        //             continue; // skip if no value
        //         }

        //         $exists = $model->newQueryWithoutScopes()
        //             ->where('tenant_id', $model->tenant_id)
        //             ->where($field, $model->$field)
        //             ->exists();

        //         if ($exists) {
        //             throw new \Exception("Duplicate entry for {$field} '{$model->$field}' within the tenant.");
        //         }
        //     }
        // });

        // Skip in CLI
        if (App::runningInConsole()) {
            return;
        }

        // ✅ Determine the tenant ID
        $tenantId = null;

        if (Auth::check()) {
            $tenantId = Auth::user()->tenant_id;
        } elseif (app()->bound('tenant_id')) {
            $tenantId = app('tenant_id'); // for impersonation mode
        }

        // If tenant context exists, apply the scope
        if ($tenantId) {
            static::addGlobalScope('tenant', function (Builder $builder) use ($tenantId) {
                $builder->where('tenant_id', $tenantId);
            });

            static::creating(function (Model $model) use ($tenantId) {
                if (!isset($model->tenant_id)) {
                    $model->tenant_id = $tenantId;
                }

                $uniqueFields = property_exists($model, 'tenantUnique') ? $model::$tenantUnique : [];

                foreach ($uniqueFields as $field) {
                    if ($model->$field === null) {
                        continue;
                    }

                    $exists = $model->newQueryWithoutScopes()
                        ->where('tenant_id', $tenantId)
                        ->where($field, $model->$field)
                        ->exists();

                    if ($exists) {
                        throw new \Exception("Duplicate entry for {$field} '{$model->$field}' within the tenant.");
                    }
                }
            });
        }
    }
}
