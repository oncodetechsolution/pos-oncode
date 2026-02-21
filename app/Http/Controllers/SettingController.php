<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;

class SettingController extends Controller
{

    public function edit()
    {
        $tenantId = auth()->user()->tenant_id;
        // $tenantId = auth()->check() ? auth()->user()->tenant_id : session('impersonated_tenant_id');

        //imporsanation fix
        // if (!$tenantId) {
        //     return redirect()->back()->with('error', 'Tenant not found or not impersonated.');
        // }
        if (session()->has('impersonated_tenant_id')) {
            return redirect()->route('dashboard')->with('error', 'Settings access is disabled during impersonation.');
        }


        $setting = SystemSetting::firstOrCreate(
            ['tenant_id' => $tenantId],
            ['currency' => 'LKR', 'base_currency' => 'LKR']
        );

        $currencies = [
            'LKR' => 'Sri Lankan Rupee (Rs)',
            'USD' => 'US Dollar ($)',
            'EUR' => 'Euro (€)',
            'GBP' => 'British Pound (£)',
            'INR' => 'Indian Rupee (₹)',
            'JPY' => 'Japanese Yen (¥)',
        ];

        return view('pages.system-settings', compact('setting', 'currencies'));
    }

    
    //common one-working
    // public function update(Request $request)
    // {
    //     // Validate currency always
    //     $request->validate([
    //         'currency' => 'required|string',
    //     ]);

    //     $setting = SystemSetting::first();
    //     $from = $setting->currency;
    //     $to = $request->currency;

    //     $isAutoBackupEnabled = $request->has('auto_backup_enabled');
    //     $backupPath = trim($request->backup_storage_path);

    //     // Validate backup path only if auto backup enabled
    //     if ($isAutoBackupEnabled && empty($backupPath)) {
    //         return redirect()->back()->with('db_error', 'Please provide a folder path for auto backup.');
    //     }

    //     if ($isAutoBackupEnabled && $backupPath && !is_dir($backupPath)) {
    //         return redirect()->back()->with('db_error', 'Invalid folder path. Please enter a valid directory.');
    //     }

    //     // Check if no changes
    //     if (
    //         $from === $to &&
    //         $setting->auto_backup_enabled === $isAutoBackupEnabled &&
    //         $setting->backup_storage_path === $backupPath
    //     ) {
    //         return redirect()->back()->with('info', 'No changes made.');
    //     }

    //     // Fetch currency conversion rate
    //     $rate = 1;
    //     $res = Http::get("https://api.exchangerate.host/convert", [
    //         'from' => $from,
    //         'to' => $to,
    //     ]);
    //     if ($res->ok() && isset($res['result'])) {
    //         $rate = $res['result'];
    //     }

    //     // Save updated settings
    //     $setting->update([
    //         'currency'            => $to,
    //         'base_currency'       => $from,
    //         'auto_backup_enabled' => $isAutoBackupEnabled,
    //         'backup_storage_path' => $backupPath,
    //     ]);

    //     session(['currency_conversion_rate' => $rate]);

    //     return redirect()->back()->with('success', 'Settings updated successfully!');
    // }

    //tenant based update -working
    public function update(Request $request)
    {
        $request->validate([
            'currency' => 'required|string',
        ]);

        $tenantId = auth()->user()->tenant_id;
        // $tenantId = auth()->check() ? auth()->user()->tenant_id : session('impersonated_tenant_id');


        $setting = SystemSetting::where('tenant_id', $tenantId)->firstOrFail();
        $from = $setting->currency;
        $to = $request->currency;

        $isAutoBackupEnabled = $request->has('auto_backup_enabled');
        $backupPath = trim($request->backup_storage_path);

        if ($isAutoBackupEnabled && empty($backupPath)) {
            return redirect()->back()->with('db_error', 'Please provide a folder path for auto backup.');
        }

        if ($isAutoBackupEnabled && !is_dir($backupPath)) {
            return redirect()->back()->with('db_error', 'Invalid folder path. Please enter a valid directory.');
        }

        if (
            $from === $to &&
            $setting->auto_backup_enabled === $isAutoBackupEnabled &&
            $setting->backup_storage_path === $backupPath
        ) {
            return redirect()->back()->with('info', 'No changes made.');
        }

        $rate = 1;
        $res = Http::get("https://api.exchangerate.host/convert", [
            'from' => $from,
            'to' => $to,
        ]);

        if ($res->ok() && isset($res['result'])) {
            $rate = $res['result'];
        }

        $setting->update([
            'currency'            => $to,
            'base_currency'       => $from,
            'auto_backup_enabled' => $isAutoBackupEnabled,
            'backup_storage_path' => $backupPath,
        ]);

        session(['currency_conversion_rate' => $rate]);

        return redirect()->back()->with('success', 'Settings updated successfully!');
    }




    //data backup
    //all backup
    //cross-platform functional
    // public function backup(Request $request)
    // {

    //     $isFullBackup = $request->has('full_backup');

    //     if (!$isFullBackup) {
    //         $request->validate([
    //             'from_date' => 'required|date',
    //             'to_date' => 'required|date|after_or_equal:from_date',
    //         ]);
    //     }


    //     $from = $request->from_date;
    //     $to = $request->to_date;
    //     $isFullBackup = $request->has('full_backup');

    //     $db = config('database.connections.mysql');
    //     $mysqldumpPath = env('MYSQLDUMP_PATH', 'mysqldump');
    //     $databaseName = $db['database'];

    //     $finalSql = "";
    //     $fileType = $isFullBackup ? "full" : "partial";
    //     $fileName = "backup_{$fileType}_{$from}_{$to}.sql";
    //     $filePath = storage_path("app/backups/$fileName");

    //     // ✅ Get all table names in the DB
    //     $tables = DB::select("SHOW TABLES");
    //     $tableKey = 'Tables_in_' . $databaseName;
    //     $allTables = array_map(fn($row) => $row->$tableKey, $tables);

    //     // ✅ Optionally filter only tables that have `created_at` column
    //     if (!$isFullBackup) {
    //         $tables = DB::select("
    //             SELECT TABLE_NAME 
    //             FROM INFORMATION_SCHEMA.COLUMNS 
    //             WHERE COLUMN_NAME = 'created_at' 
    //             AND TABLE_SCHEMA = ?
    //         ", [$databaseName]);

    //         $allTables = array_map(fn($row) => $row->TABLE_NAME, $tables);
    //     }

    //     if (empty($allTables)) {
    //         return back()->with('db_error', 'No tables found for backup.');
    //     }

    //     \Log::info("Backing up " . count($allTables) . " tables: " . implode(', ', $allTables));

    //     foreach ($allTables as $table) {
    //         $whereClause = $isFullBackup ? '' :
    //             " --where=\"created_at BETWEEN '$from 00:00:00' AND '$to 23:59:59'\"";

    //         $cmd = "\"{$mysqldumpPath}\""
    //             . " --user={$db['username']}"
    //             . " --password={$db['password']}"
    //             . " --host=127.0.0.1"
    //             . " --port=" . ($db['port'] ?? 3306)
    //             . " --protocol=TCP"
    //             . " {$databaseName} $table{$whereClause}";

    //         $output = shell_exec("$cmd 2>&1");

    //         if (str_contains($output, 'ERROR') || str_contains($output, 'mysqldump')) {
    //             return back()->with('db_error', "Backup failed for table `$table`: $output");
    //         }

    //         $finalSql .= $output . "\n\n";
    //     }

    //     file_put_contents($filePath, $finalSql);

    //     return response()->download($filePath)->deleteFileAfterSend(true);
    // }


//tenant based backup-working excludes admin tables
    public function backup(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        $isFullBackup = $request->has('full_backup');

        if (!$isFullBackup) {
            $request->validate([
                'from_date' => 'required|date',
                'to_date' => 'required|date|after_or_equal:from_date',
            ]);
        }

        $from = $request->from_date;
        $to = $request->to_date;

        $db = config('database.connections.mysql');
        $mysqldumpPath = env('MYSQLDUMP_PATH', 'mysqldump');
        $databaseName = $db['database'];
        $excludedTables = ['admins', 'tenants', 'tenant_requests'];

        $finalSql = "";
        $fileType = $isFullBackup ? "full" : "partial";
        $fileName = "backup_{$fileType}_{$from}_{$to}_{$tenantId}.sql";
        $filePath = storage_path("app/backups/$fileName");

        $tables = DB::select("SHOW TABLES");
        $tableKey = 'Tables_in_' . $databaseName;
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

            $whereParts = ["tenant_id = '$tenantId'"];
            if (!$isFullBackup && $fields->contains('created_at')) {
                $whereParts[] = "created_at BETWEEN '$from 00:00:00' AND '$to 23:59:59'";
            }

            $whereClause = ' --where="' . implode(' AND ', $whereParts) . '"';

            $cmd = "\"{$mysqldumpPath}\""
                . " --user={$db['username']}"
                . " --password={$db['password']}"
                . " --host=127.0.0.1"
                . " --port=" . ($db['port'] ?? 3306)
                . " --protocol=TCP"
                . " {$databaseName} $table$whereClause";

            $output = shell_exec("$cmd 2>&1");

            if (str_contains($output, 'ERROR') || str_contains($output, 'mysqldump')) {
                return back()->with('db_error', "Backup failed for `$table`: $output");
            }

            $finalSql .= $output . "\n\n";
        }

        file_put_contents($filePath, $finalSql);
        return response()->download($filePath)->deleteFileAfterSend(true);
    }

    //entire db restore-working
    public function restore(Request $request)
    {
        \Log::info('Restore method hit');

        $request->validate([
            'sql_file' => 'required|file|mimetypes:text/plain,application/sql,application/octet-stream',
        ]);

        \Log::info('SQL file passed validation');

        $file = $request->file('sql_file');
        $filePath = $file->getRealPath();

        if (!file_exists($filePath)) {
            \Log::error('Uploaded SQL file does not exist at path: ' . $filePath);
            return back()->with('db_error', 'SQL file not accessible.');
        }

        $sqlContent = file_get_contents($filePath);
        if (empty($sqlContent)) {
            return back()->with('db_error', 'SQL file is empty.');
        }

        $statements = explode(";\n", $sqlContent); // Split SQL by statement
        $createSql = '';
        $insertSql = '';

        foreach ($statements as $stmt) {
            $trimmed = trim($stmt);

            if (empty($trimmed)) {
                continue;
            }

            // Skip some MariaDB dump metadata
            if (
                (stripos($trimmed, 'LOCK TABLES') === 0 ||
                stripos($trimmed, 'UNLOCK TABLES') === 0 ||
                stripos($trimmed, 'ALTER TABLE') === 0 ||
                stripos($trimmed, '/*!') === 0)
                && stripos($trimmed, 'INSERT INTO') === false
            ) {
                continue;
            }

            if (stripos($trimmed, 'CREATE TABLE') === 0) {
                $createSql .= $trimmed . ";\n";
            } elseif (stripos($trimmed, 'INSERT INTO') === 0) {
                // INSERT IGNORE to prevent errors
                $insertSql .= preg_replace('/^INSERT INTO/i', 'INSERT IGNORE INTO', $trimmed) . ";\n";
            }
        }

        $createFile = storage_path('app/temp_create.sql');
        $insertFile = storage_path('app/temp_insert.sql');

        file_put_contents($createFile, $createSql);
        file_put_contents($insertFile,
            "SET FOREIGN_KEY_CHECKS=0;\n" . // Disable FK checks before insert
            $insertSql .
            "SET FOREIGN_KEY_CHECKS=1;\n"   // Re-enable FK checks after insert
        );

        $db = config('database.connections.mysql');
        $mysqlPath = env('MYSQL_PATH', 'C:/xampp/mysql/bin/mysql.exe');

        // Execute create (structure)
        $cmd1 = "\"{$mysqlPath}\" -u{$db['username']} -h {$db['host']} -P {$db['port']} {$db['database']} < \"{$createFile}\"";
        \Log::info("Create command: $cmd1");
        shell_exec($cmd1 . ' 2>&1');
        \Log::info('Create statements executed successfully');

        // Execute insert (data)
        $cmd2 = "\"{$mysqlPath}\" -u{$db['username']} -h {$db['host']} -P {$db['port']} {$db['database']} < \"{$insertFile}\"";
        \Log::info("Insert command: $cmd2");
        $output = shell_exec($cmd2 . ' 2>&1');
        \Log::info("Restore insert output: $output");

        @unlink($createFile);
        @unlink($insertFile);

        if (str_contains($output, 'ERROR')) {
            if (str_contains($output, 'Duplicate entry')) {
                return back()->with('db_error', 'Restore completed: Some or all records already exist in the database.');
            } else {
                return back()->with('db_error', 'Restore completed with some insert errors. Check logs.');
            }
        }

        return back()->with('db_success', 'Database merged successfully!');
    }


}
