<?php


namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\BaseModel;
use App\Traits\HasTenantScope;
class Supplier extends BaseModel
{
    use HasFactory, SoftDeletes;

    use HasTenantScope;
    protected $fillable = [
        'name',
        'email',
        'contact_number',
        'address',
        'category',
        'rating',
        'total_orders',
        'status','tenant_id',
    ];

    protected $casts = [
        'rating' => 'decimal:1'
    ];

    //altaf
    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}