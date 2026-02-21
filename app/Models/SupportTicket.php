<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HasTenantScope; // ✅ Your existing trait
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SupportTicket extends Model
{
    use HasFactory, HasTenantScope; // ✅ Apply the trait

    protected $fillable = [
        'tenant_id',
        'subject',
        'message',
        'status',
    ];

    // Relationship to know which tenant sent the ticket
    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }
}
