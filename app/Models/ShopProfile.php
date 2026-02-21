<?php

namespace App\Models;

use App\Traits\HasTenantScope; // 👈 Your multi-tenant trait
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShopProfile extends Model
{
    use HasFactory;
    use HasTenantScope; // 👈 Apply the trait

    protected $fillable = [
        'tenant_id',
        'shop_name',
        'shop_address',
        'shop_phone',
        'shop_email',
        'shop_logo',
    ];

    /**
     * Define the relationship to the Tenant model.
     * A ShopProfile belongs to one Tenant.
     */
    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }
}