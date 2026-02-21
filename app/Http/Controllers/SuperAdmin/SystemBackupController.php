<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use App\Models\SuperAdminSetting;
use Illuminate\Support\Facades\Auth; // ✅ ADD: Import the Auth facade

class SystemBackupController extends Controller
{
    public function fullBackup(Request $request)
    {
        // if (!auth()->user()->isSuperAdmin()) abort(403);

        // ✅ MODIFIED: Use Auth::guard('admin')->user() to get the correct user
        $admin = Auth::guard('admin')->user();

        // Now check the method on the authenticated admin user
        if (!$admin || !$admin->isSuperAdmin()) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date|after_or_equal:from_date',
        ]);

        $isFullBackup = $request->has('full_backup');
        $from = $request->from_date;
        $to = $request->to_date;

        $db = config('database.connections.mysql');
        $mysqldumpPath = env('MYSQLDUMP_PATH', 'mysqldump');
        $database = $db['database'];

        $tables = DB::select("SHOW TABLES");
        $tableKey = 'Tables_in_' . $database;
        $allTables = array_map(fn($row) => $row->$tableKey, $tables);

        if (!$isFullBackup) {
            $tables = DB::select("
                SELECT TABLE_NAME FROM INFORMATION_SCHEMA.COLUMNS 
                WHERE COLUMN_NAME = 'created_at' 
                AND TABLE_SCHEMA = ?", [$database]);
            $allTables = array_map(fn($row) => $row->TABLE_NAME, $tables);
        }

        if (empty($allTables)) {
            return back()->with('db_error', 'No tables found for backup.');
        }

        $fileType = $isFullBackup ? 'full' : 'partial';
        $fileName = "backup_{$fileType}_" . now()->format('Ymd_His') . ".sql";
        $filePath = storage_path("app/backups/$fileName");

        $finalSql = "";
        foreach ($allTables as $table) {
            $where = !$isFullBackup ? " --where=\"created_at BETWEEN '$from 00:00:00' AND '$to 23:59:59'\"" : '';
            $cmd = "\"{$mysqldumpPath}\" --user={$db['username']} --password={$db['password']} --host=127.0.0.1 --port={$db['port']} {$database} {$table}{$where}";
            $output = shell_exec("$cmd 2>&1");

            if (str_contains($output, 'ERROR')) {
                return back()->with('db_error', "Backup failed for table `$table`: $output");
            }

            $finalSql .= $output . "\n\n";
        }

        file_put_contents($filePath, $finalSql);
        return response()->download($filePath)->deleteFileAfterSend(true);
    }

    public function restore(Request $request)
    {
        // if (!auth()->user()->isSuperAdmin()) abort(403);

        // ✅ MODIFIED: Use Auth::guard('admin')->user() to get the correct user
        $admin = Auth::guard('admin')->user();

        // Now check the method on the authenticated admin user
        if (!$admin || !$admin->isSuperAdmin()) {
            abort(403, 'Unauthorized action.');
        }
        
        $request->validate([
            'sql_file' => 'required|file|mimetypes:text/plain,application/sql,application/octet-stream',
        ]);

        $sql = file_get_contents($request->file('sql_file')->getRealPath());
        if (empty($sql)) return back()->with('db_error', 'SQL file is empty.');

        $createSql = '';
        $insertSql = '';
        foreach (explode(";\n", $sql) as $stmt) {
            $stmt = trim($stmt);
            if (empty($stmt)) continue;
            if (stripos($stmt, 'CREATE TABLE') === 0) {
                $createSql .= "$stmt;\n";
            } elseif (stripos($stmt, 'INSERT INTO') === 0) {
                $insertSql .= preg_replace('/^INSERT INTO/i', 'INSERT IGNORE INTO', $stmt) . ";\n";
            }
        }

        $db = config('database.connections.mysql');
        $mysqlPath = env('MYSQL_PATH', 'mysql');
        $createFile = storage_path('app/temp_create.sql');
        $insertFile = storage_path('app/temp_insert.sql');

        file_put_contents($createFile, $createSql);
        file_put_contents($insertFile, "SET FOREIGN_KEY_CHECKS=0;\n$insertSql\nSET FOREIGN_KEY_CHECKS=1;");

        shell_exec("\"$mysqlPath\" -u{$db['username']} -h{$db['host']} -P{$db['port']} {$db['database']} < \"$createFile\"");
        $output = shell_exec("\"$mysqlPath\" -u{$db['username']} -h{$db['host']} -P{$db['port']} {$db['database']} < \"$insertFile\"");

        @unlink($createFile);
        @unlink($insertFile);

        return str_contains($output, 'ERROR')
            ? back()->with('db_error', 'Restore encountered errors. Check logs.')
            : back()->with('db_success', 'Database restored successfully!');
    }

    public function toggleAutoBackup(Request $request)
{
    $validated = $request->validate([
        'backup_storage_path' => 'nullable|string|max:255',
    ]);

    $setting = SuperAdminSetting::first() ?? new SuperAdminSetting();

    $setting->auto_backup_enabled = $request->has('auto_backup_enabled');
    $setting->backup_storage_path = $request->backup_storage_path;
    $setting->save();

    return back()->with('success', 'Backup settings updated successfully!');
}
}
