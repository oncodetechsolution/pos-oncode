<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\BaseModel;
use App\Traits\HandlesLocalDateFields;
use Carbon\Carbon;
use App\Traits\HasTenantScope;

class Order extends BaseModel
{
    use HasFactory, HasTenantScope, HandlesLocalDateFields;

    protected $localDateFields = ['purchase_date', 'due_date'];

    protected $fillable = [
        'order_id', 'supplier_id', 'purchase_date', 'due_date',
        'subtotal', 'cash_discount', 'payment_method', 'tenant_id',
        'supplier_invoice_no',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }


    public function items()
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    /**
     * ✅ ADD: Relationship to the GRNs linked to this Purchase Invoice.
     */
    public function grns()
    {
        return $this->belongsToMany(Grn::class, 'grn_order', 'order_id', 'grn_id');
    }

    /**
     * ✅ FIX: ADD THIS MISSING RELATIONSHIP
     * Defines the one-to-one polymorphic relationship to the PaymentRecord model.
     * The name 'source' corresponds to the `morphTo()` method in the PaymentRecord model.
     */
    public function paymentRecord()
    {
        return $this->morphOne(PaymentRecord::class, 'source');
    }

    /**
     * ✅ ADD: Accessor to get the related bank transaction.
     * This is used in the blade file to pre-fill the modal.
     */
    public function getBankTransactionAttribute()
    {
        // This finds the bank transaction record linked to this specific order's ID.
        return BankTransaction::where('description', 'like', "Payment for {$this->order_id}%")->first();
    }
}
