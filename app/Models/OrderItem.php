<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\BaseModel;
use App\Traits\HandlesLocalDateFields;
use Carbon\Carbon;
use App\Traits\HasTenantScope;

class OrderItem extends BaseModel
{
    use HasFactory, HasTenantScope;

    protected $fillable = [
        'order_id', 'item_code', 'quantity',
        'unit_price', 'tax', 'discount', 'total', 'tenant_id'
    ];

    public function inventory()
    {
        return $this->belongsTo(Inventory::class, 'item_code', 'id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
