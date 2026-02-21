<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tenant extends Model
{
    protected $fillable = [
        'name',
        'email',
        'phone',
        'tenant_id',
        'package_id', 
        'subscribed_at', 
        'subscription_expires_at', 
    ];

    /**
     * Get the package associated with the tenant.
     */
    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    public function supportTickets()
    {
        return $this->hasMany(SupportTicket::class);
    }
}
