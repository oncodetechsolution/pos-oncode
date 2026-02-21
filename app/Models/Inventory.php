<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\BaseModel;
use App\Traits\HasTenantScope;
class Inventory extends BaseModel
{
    use HasFactory;
    use HasTenantScope;
    protected static $tenantUnique = ['item_code'];

    protected $fillable = [
        'item_code', 
        'name', 
        'category', 
        // 'price', 
        'retail_price',
        'retail_price_2',      // ADDED
        'retail_price_3',      // ADDED
        'wholesale_price',
        'wholesale_price_2',   // ADDED
        'wholesale_price_3',   // ADDED
        'cost',
        'cost_2',              // ADDED
        'cost_3', 
        'tax', 
        'stock_quantity', 
        'image', 
        'description',
        'status',
        'supplier_id',
        'tenant_id',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function invoiceItems()
{
    return $this->hasMany(InvoiceItem::class, 'item_code', 'id');
}

public function orderItems()
{
    return $this->hasMany(OrderItem::class, 'item_code', 'id');
}

public function stockAdjustments()
{
    return $this->hasMany(StockAdjustment::class, 'inventory_id', 'id');
}

/**
     * An Inventory item can be in many GRN Items.
     */
    public function grnItems()
    {
        return $this->hasMany(GrnItem::class, 'inventory_id', 'id');
    }

    /**
     * An Inventory item can be in many Goods Return Items.
     */
    public function goodsReturnItems()
    {
        return $this->hasMany(GoodsReturnItem::class, 'inventory_id', 'id');
    }
}
