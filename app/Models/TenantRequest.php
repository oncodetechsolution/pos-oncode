<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne; 

class TenantRequest extends Model
{
    protected $fillable = ['name','email','status','package_id','phone','payment_status'];

    public function package() {
        return $this->belongsTo(\App\Models\Package::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }
}
