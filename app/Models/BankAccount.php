<?php

// app/Models/BankAccount.php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

use App\Models\BaseModel; // Import the BaseModel instead of Eloquent Model
use App\Traits\HasTenantScope;
class BankAccount extends BaseModel
{
    use HasFactory, SoftDeletes;
    use HasTenantScope;


    protected $fillable = [
        'name', 'account_number', 'account_type', 
        'opening_balance', 'description','tenant_id','available_balance', 
    ];

    public function transactions()
    {
        return $this->hasMany(BankTransaction::class);
    }
}