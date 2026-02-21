<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Models\BaseModel;
use App\Traits\HasTenantScope;

class User extends Authenticatable
{
    use HasFactory, Notifiable;
     use HasTenantScope;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'profile_image',
        'role',
        'created_by',
        'permissions',
         'tenant_id', // ✅ Add this line
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'permissions' => 'array', // auto converts JSON to array
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    // public function isAdmin() {
    //     return $this->role === 'admin';
    // }

    // public function isSubAdmin() {
    //     return $this->role === 'subadmin';
    // }

    // public function hasPermission($module) {
    //     return $this->isAdmin() || in_array($module, $this->permissions ?? []);
    // }

    /**
     * Define the relationship to the Tenant model.
     * This is crucial for fetching package details for admin users.
     */
    public function tenant()
    {
        // This assumes 'tenant_id' on the users table matches 'tenant_id' on the tenants table.
        return $this->belongsTo(Tenant::class, 'tenant_id', 'tenant_id');
    }

    /**
     * Checks if the user is the primary admin of their tenant account.
     *
     * @return bool
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Checks if the user is a sub-admin.
     *
     * @return bool
     */
    public function isSubAdmin(): bool
    {
        return $this->role === 'subadmin';
    }

    /**
     * ✅ UPDATED AND ENHANCED PERMISSION LOGIC
     * This is now the single source of truth for permission checking.
     *
     * @param string $permission The permission key to check (e.g., 'billing', 'inventory').
     * @return bool
     */
    public function hasPermission($permission): bool
    {
        // 1. Grant default permissions that all users should have.
        if (in_array($permission, ['dashboard', 'setting'])) {
            return true;
        }

        // 2. If the user is a sub-admin, check their personal `permissions` column.
        if ($this->isSubAdmin()) {
            // The `?? []` ensures this doesn't fail if the permissions column is null.
            return in_array($permission, $this->permissions ?? []);
        }

        // 3. If the user is a main admin, derive permissions from their tenant's package.
        // We use optional chaining `?->` to prevent errors if relationships are null.
        if ($this->isAdmin()) {
            return in_array($permission, $this->tenant?->package?->permissions ?? []);
        }

        // 4. Deny by default if none of the above conditions are met.
        return false;
    }

    /**
     * ✅ NEW HELPER METHOD
     * Checks if the tenant's package allows for sub-admin management.
     * This is used to protect routes and show/hide UI elements.
     *
     * @return bool
     */
    public function canManageSubAdmins(): bool
    {
        // Only main tenant admins can ever manage sub-admins.
        if (!$this->isAdmin()) {
            return false;
        }

        // Check the package limit. If it's not 'none', they are allowed.
        return $this->tenant?->package?->rolebased_admin_limit !== 'none';
    }


}