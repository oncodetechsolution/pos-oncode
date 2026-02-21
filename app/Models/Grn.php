<?php

namespace App\Models;

use App\Traits\HasTenantScope; // Your trait path might be App\Traits\HasTenantScope
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

class Grn extends Model
{
    use HasFactory, HasTenantScope;

    /**
     * The attributes that are mass assignable.
     * ✅ CORRECTED: Updated to match your migration.
     */
    protected $fillable = [
        'purchase_order_id',
        'received_by',      // Changed from received_by_id
        'checked_by',       // Changed from checked_by_id
        'grn_number',
        'received_date',
        'total_amount',
        'notes',
        'status',
    ];

    /**
     * Automatically convert the GRN number to uppercase before saving.
     */
    protected function grnNumber(): Attribute
    {
        return Attribute::make(
            set: fn ($value) => strtoupper($value),
        );
    }

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function items()
    {
        return $this->hasMany(GrnItem::class);
    }

    /**
     * ✅ ADD: The inverse relationship (optional but recommended).
     */
    public function purchaseInvoices()
    {
        return $this->belongsToMany(Order::class, 'grn_order', 'grn_id', 'order_id');
    }
}