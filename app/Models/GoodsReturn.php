<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GoodsReturn extends Model
{
    use HasFactory, HasTenantScope;

    protected $fillable = [
        'grn_id',
        'supplier_id',
        'return_note_number',
        'return_date',
        'reason',
        'return_type',
    ];

    public function grn()
    {
        return $this->belongsTo(Grn::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items()
    {
        return $this->hasMany(GoodsReturnItem::class);
    }
}