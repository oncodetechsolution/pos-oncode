<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\BaseModel;
use App\Traits\HasTenantScope;

class DraftInvoiceItem extends BaseModel
{
    use HasFactory;
    use HasTenantScope;

    protected $fillable = [
        'draft_invoice_id', 'item_code', 'quantity',
        'unit_price', 'tax', 'discount', 'total','tenant_id',
    ];

    public function inventory()
    {
        return $this->belongsTo(Inventory::class, 'item_code', 'id');
    }

    public function invoice()
    {
        return $this->belongsTo(DraftInvoice::class);
    }
}
