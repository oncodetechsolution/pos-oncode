<?php

namespace App\Models;

use App\Traits\HasTenantScope; // Your crucial trait
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrder extends Model
{
    use HasFactory, HasTenantScope;

    protected $fillable = [
        'supplier_id',
        'po_number',
        'order_date',
        'expected_date',
        'total_amount',
        'status',
        'notes',
        // tenant_id is handled by the trait
    ];

    /**
     * Automatically convert the PO number to uppercase before saving.
     * This enforces case-insensitivity for uniqueness.
     */
    protected function poNumber(): Attribute
    {
        return Attribute::make(
            set: fn (string $value) => strtoupper($value),
        );
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items()
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }
}