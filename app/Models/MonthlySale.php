<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\BaseModel;

class MonthlySale extends BaseModel
{
    use HasFactory;

    protected $fillable = [
        'month', 'year', 'amount', 'order_count'
    ];
}