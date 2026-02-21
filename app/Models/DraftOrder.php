<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\BaseModel;
use App\Traits\HandlesLocalDateFields;
use Carbon\Carbon;
use App\Traits\HasTenantScope;

class DraftOrder extends BaseModel
{
    use HasFactory, HasTenantScope, HandlesLocalDateFields;

    protected $localDateFields = ['purchase_date', 'due_date'];

    protected $fillable = [
        'draft_order_id', 'supplier_id', 'purchase_date', 'due_date',
        'subtotal', 'cash_discount', 'payment_method', 'tenant_id'
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items()
    {
        return $this->hasMany(DraftOrderItem::class);
    }
}

