<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GoodsReturnItem extends Model
{
    use HasFactory;

    // No tenant scope needed as it's always linked to a GoodsReturn which has a scope
    public $timestamps = false; // Often not needed for item tables

    protected $fillable = [
        'goods_return_id',
        'inventory_id',
        'quantity_returned',
    ];

    public function goodsReturn()
    {
        return $this->belongsTo(GoodsReturn::class);
    }

    public function inventory()
    {
        return $this->belongsTo(Inventory::class);
    }
}