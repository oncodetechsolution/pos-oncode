<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SuperAdminSetting extends Model
{
    use HasFactory;

    // protected $fillable = ['auto_backup_enabled', 'last_auto_backup_at', 'backup_storage_path'];

    protected $fillable = [
        'auto_backup_enabled',
        'backup_storage_path',
        'last_auto_backup_at',
        'app_name',
        'app_phone',
        'app_email',
        'app_logo', // ✅ ADD
        'payment_gateway_enabled',
    ];
}
