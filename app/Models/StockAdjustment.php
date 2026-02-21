<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HasTenantScope; // 👈 IMPORTANT: Your multi-tenant trait
use Illuminate\Database\Eloquent\Factories\HasFactory;

class StockAdjustment extends Model
{
    use HasFactory;
    use HasTenantScope; // 👈 Apply the trait

    protected $fillable = [
        'tenant_id',
        'inventory_id',
        'user_id',
        'type',
        'quantity',
        'reason',
    ];

    /**
     * Get the inventory item that was adjusted.
     */
    public function inventory()
    {
        return $this->belongsTo(Inventory::class);
    }

    /**
     * Get the user who made the adjustment.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
