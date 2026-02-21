<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\DB;

class DailyDatabaseBackup extends Command
{
    protected $signature = 'db:daily-backup';
    protected $description = 'Daily database backup if enabled';

//working scheduled backup entire db
    
// public function handle()
// {
//     $setting = SystemSetting::first();

//     if (!$setting || !$setting->auto_backup_enabled) {
//         \Log::info('Auto backup is disabled. Skipping...');
//         return 0;
//     }

//     $db = config('database.connections.mysql');

//     // Use custom backup path or default storage path fallback
//     $backupPath = $setting->backup_storage_path ?: storage_path('app/backups/auto');

//     // Create folder if doesn't exist
//     if (!File::exists($backupPath)) {
//         File::makeDirectory($backupPath, 0775, true);
//     }

//     // Overwrite previous backup
//     $file = rtrim($backupPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'daily_backup.sql';

//     $cmd = sprintf(
//         'mysqldump -u%s -p%s -h%s -P%s %s > %s',
//         escapeshellarg($db['username']),
//         escapeshellarg($db['password']),
//         escapeshellarg($db['host']),
//         escapeshellarg($db['port'] ?? 3306),
//         escapeshellarg($db['database']),
//         escapeshellarg($file)
//     );

//     exec($cmd, $output, $returnVar);

//     if ($returnVar === 0) {
//         \Log::info("Auto backup successful: $file");
//         $setting->update(['last_auto_backup_at' => now()]);
//     } else {
//         \Log::error('Auto backup failed', ['cmd' => $cmd, 'output' => $output]);
//     }

//     return 0;
// }


//tenant based backup working one
public function handle()
{
    $db = config('database.connections.mysql');
    $mysqldumpPath = env('MYSQLDUMP_PATH', 'mysqldump');
    $excludedTables = ['admins', 'tenants', 'tenant_requests'];

    $tenants = SystemSetting::where('auto_backup_enabled', true)->get();

    if ($tenants->isEmpty()) {
        \Log::info('⏭️ No tenants enabled auto backup. Skipping...');
        return 0;
    }

    foreach ($tenants as $setting) {
        $tenantId = $setting->tenant_id;

        if (!$tenantId) {
            \Log::warning('❌ Skipped setting without tenant_id.');
            continue;
        }

        $backupPath = $setting->backup_storage_path ?: storage_path("app/backups/auto/$tenantId");

        if (!File::exists($backupPath)) {
            File::makeDirectory($backupPath, 0775, true);
        }

        $file = $backupPath . '/daily_backup.sql';
        $finalSql = "";

        $tables = DB::select("SHOW TABLES");
        $tableKey = 'Tables_in_' . $db['database'];
        $allTables = array_map(fn($row) => $row->$tableKey, $tables);

        foreach ($allTables as $table) {
            if (in_array($table, $excludedTables)) {
                continue;
            }

            $columns = DB::select("SHOW COLUMNS FROM `$table`");
            $fields = collect($columns)->pluck('Field');

            if (!$fields->contains('tenant_id')) {
                continue;
            }

            $whereClause = "--where=\"tenant_id = '$tenantId'\"";

            $cmd = "\"{$mysqldumpPath}\""
                . " --user={$db['username']}"
                . " --password={$db['password']}"
                . " --host={$db['host']}"
                . " --port=" . ($db['port'] ?? 3306)
                . " --protocol=TCP"
                . " {$db['database']} $table $whereClause";

            $output = shell_exec("$cmd 2>&1");

            if (str_contains($output, 'ERROR') || empty(trim($output))) {
                \Log::error("❌ Backup failed/skipped for [$table] tenant [$tenantId].", ['output' => $output]);
                continue;
            }

            $finalSql .= $output . "\n\n";
        }

        if (!empty(trim($finalSql))) {
            file_put_contents($file, $finalSql);
            $setting->update(['last_auto_backup_at' => now()]);
            \Log::info("✅ Backup completed for tenant [$tenantId]. File: $file");
        } else {
            \Log::warning("⚠️ No data dumped for tenant [$tenantId]. File not created.");
        }
    }

    return 0;
}


}
