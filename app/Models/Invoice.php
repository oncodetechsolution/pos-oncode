<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\BaseModel;
use App\Traits\HandlesLocalDateFields;
use Carbon\Carbon;
use App\Traits\HasTenantScope;

class Invoice extends BaseModel
{
    use HasFactory,HandlesLocalDateFields;

     use HasTenantScope;

    // Define which fields are treated as date-only
    protected $localDateFields = ['billing_date', 'due_date'];

    protected $fillable = [
        'invoice_id', 'customer_id', 'prepared_by',
        'preparer_phone', 'preparer_email', 'billing_date',
        'due_date', 'subtotal','cash_discount','payment_method','tenant_id',// ✅ this must be here!
    ];

    // public function setBillingDateAttribute($value)
    // {
    //     $this->attributes['billing_date'] = Carbon::parse($value)
    //         ->timezone(config('app.timezone'))
    //         ->toDateString();
    // }

    // public function setDueDateAttribute($value)
    // {
    //     $this->attributes['due_date'] = Carbon::parse($value)
    //         ->timezone(config('app.timezone'))
    //         ->toDateString();
    // }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id', 'id');
    }

    public function items()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    //transaction
    // public function payment()
    // {
    //     return $this->hasOne(Payment::class, 'invoice_id', 'id');
    // }
     public function paymentRecords()
    {
        // Assumes 'source_id' is the invoice's `id` and 'source_type' is 'App\Models\Invoice'
        return $this->morphMany(PaymentRecord::class, 'source');
    }


}
