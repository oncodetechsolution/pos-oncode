<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;

use Illuminate\Database\Eloquent\Model;
use App\Models\BaseModel;
use App\Traits\HandlesLocalDateFields;
use App\Traits\HasTenantScope;

class Expenses extends BaseModel
{
    
    use HasFactory,HandlesLocalDateFields;

    use HasTenantScope;
    // protected $localDateFields = ['expense_date'];

    protected $fillable = [
        'category', 'expense_date', 'reference',
        'description', 'amount', 'status', 'payment_method','tenant_id','reference_id',
    ];

    protected $casts = [
        'expense_date' => 'date'
    ];

    // I recommend removing this default. The form will handle the default selection.
    /*
    protected $attributes = [
        'payment_method' => 'Cash',
    ];
    */


    public function category()
    {
      
    }
    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
