<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\BaseModel;
use App\Traits\HasTenantScope;
class Customer extends BaseModel
{
    use HasFactory;
    use HasTenantScope;

    protected $fillable = [
        'customer_id', 'image', 'name', 'phone', 'email',
        'address', 'type', 'status', 'note','tenant_id',
    ];

    // protected $appends = ['due_status'];

    // public function purchase() {
    //     return $this->hasOne(CustomerPurchase::class);
    // }

    // public function getDueStatusAttribute() {
    //     return $this->purchase && $this->purchase->total_due > 0 ? 'pending' : 'paid';
    // }

    //altaf
    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }
}
