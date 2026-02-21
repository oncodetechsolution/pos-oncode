<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GrnItem extends Model
{
    use HasFactory, HasTenantScope;

    protected $fillable = [
        'grn_id',
        'inventory_id',
        'quantity_ordered',
        'quantity_received',
        'comment',
    ];

    public function grn()
    {
        return $this->belongsTo(Grn::class);
    }

    public function inventory()
    {
        return $this->belongsTo(Inventory::class, 'inventory_id');
    }
}