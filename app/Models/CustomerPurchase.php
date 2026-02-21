<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\BaseModel;

class CustomerPurchase extends BaseModel
{
    use HasFactory;

    protected $fillable = [
        'customer_id', 'total_purchase', 'total_paid', 'total_due'
    ];

    public function customer() {
        return $this->belongsTo(Customer::class);
    }
}
