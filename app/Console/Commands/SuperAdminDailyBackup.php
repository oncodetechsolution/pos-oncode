<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use App\Models\SuperAdminSetting;

class SuperAdminDailyBackup extends Command
{
    protected $signature = 'db:superadmin-backup';
    protected $description = 'Daily backup for Super Admin';

    public function handle()
    {
        $setting = SuperAdminSetting::first();

        if (!$setting || !$setting->auto_backup_enabled) {
            \Log::info('Super Admin auto backup is disabled.');
            return 0;
        }

        $db = config('database.connections.mysql');
        $backupPath = $setting->backup_storage_path ?: storage_path('app/backups/superadmin');

        if (!File::exists($backupPath)) {
            File::makeDirectory($backupPath, 0775, true);
        }

        $file = $backupPath . '/daily_superadmin_backup.sql';
        $cmd = sprintf(
            'mysqldump -u%s -p%s -h%s -P%s %s > %s',
            escapeshellarg($db['username']),
            escapeshellarg($db['password']),
            escapeshellarg($db['host']),
            escapeshellarg($db['port'] ?? 3306),
            escapeshellarg($db['database']),
            escapeshellarg($file)
        );

        exec($cmd, $output, $status);

        if ($status === 0) {
            \Log::info("Super Admin DB backup successful: $file");
            $setting->update(['last_auto_backup_at' => now()]);
        } else {
            \Log::error("Backup failed", ['cmd' => $cmd, 'output' => $output]);
        }

        return 0;
    }
}
