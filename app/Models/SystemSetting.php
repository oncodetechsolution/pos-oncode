<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\BaseModel;
use App\Traits\HasTenantScope;
class SystemSetting extends BaseModel
{
    use HasTenantScope;
    // protected static $tenantUnique = ['tenant_id']; // Only one row per tenant

    protected $fillable = ['currency','base_currency','auto_backup_enabled','last_auto_backup_at','backup_storage_path','tenant_id',];
}
