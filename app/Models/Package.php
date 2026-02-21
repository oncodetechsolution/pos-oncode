<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Package extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description', 
        'type',
        'price',
        'permissions',
        'rolebased_admin_limit',
        'is_active',
        'currency', 
        'save_percentage',
    ];

    protected $casts = [
        'permissions' => 'array',
        'price' => 'float',
        'is_active' => 'boolean',
    ];
}
