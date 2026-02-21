<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'tenant_request_id',
        'transaction_id',
        'amount',
        'currency',
        'method',
        'status',
        'gateway_response',
        'payment_slip_path',
        'paid_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'paid_at' => 'datetime',
    ];

    /**
     * Get the tenant request that owns the payment.
     */
    public function tenantRequest()
    {
        return $this->belongsTo(TenantRequest::class);
    }
}