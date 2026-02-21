<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HasTenantScope;

class ExpenseCategory extends Model
{
    use HasTenantScope;

    protected $fillable = ['name'];
}
