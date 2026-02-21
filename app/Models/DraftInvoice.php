<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\BaseModel;
use App\Traits\HandlesLocalDateFields;
use App\Traits\HasTenantScope;
class DraftInvoice extends BaseModel
{
    use HasFactory,HandlesLocalDateFields;

    use HasTenantScope;
    // Define which fields are treated as date-only
    protected $localDateFields = ['billing_date', 'due_date'];

    protected $fillable = [
        'draft_invoice_id', 'customer_id', 'prepared_by',
        'preparer_phone', 'preparer_email', 'billing_date',
        'due_date', 'subtotal','cash_discount','payment_method','tenant_id', // ✅ this must be here!
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id', 'id');
    }

    public function items()
    {
        return $this->hasMany(DraftInvoiceItem::class);
    }

}
