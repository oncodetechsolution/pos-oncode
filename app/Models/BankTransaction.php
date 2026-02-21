<?php

// app/Models/BankTransaction.php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\BaseModel;
use App\Traits\HandlesLocalDateFields;
use App\Traits\HasTenantScope;
class BankTransaction extends BaseModel
{
    use HasFactory,HandlesLocalDateFields;
    use HasTenantScope;

    // Define which fields are treated as date-only
    // protected $localDateFields = ['transaction_date'];

    protected $fillable = [
        'bank_account_id', 'transaction_date', 'type',
        'reference', 'description', 'amount', 'balance', 'status','tenant_id',
    ];

    protected $casts = [
        'transaction_date' => 'date'
    ];

    // public function account()
    // {
    //     return $this->belongsTo(BankAccount::class, 'bank_account_id');
    // }
     public function bankAccount()
    {
        // A BankTransaction belongs to one BankAccount.
        // The foreign key is 'bank_account_id' on the bank_transactions table.
        // The primary key is 'id' on the bank_accounts table.
        return $this->belongsTo(BankAccount::class);
    }
}