<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\HasTenantScope; // <-- Your trait

class PaymentRecord extends Model
{
    use HasFactory, HasTenantScope; // <-- Add your trait here

    protected $fillable = [
        'tenant_id',
        'type',
        'payment_date',
        'description',
        'reference_id',
        'source_id',
        'source_type',
        'subtotal',
        'paid_amount',
        'due_amount',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'subtotal' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'due_amount' => 'decimal:2',
    ];

    /**
     * Get the parent source model (Invoice or Order).
     */
    public function source()
    {
        return $this->morphTo();
    }
}