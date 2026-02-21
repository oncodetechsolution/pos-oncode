<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use App\Models\Tenant;
use App\Models\TenantRequest;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    

    public function index()
    {
        // 📌 Counts
        $totalRequests = TenantRequest::count();
        $pendingRequests = TenantRequest::where('status', 'pending')->count();
        $activeTenants = Tenant::count();

        // 📌 DB Size
        $databaseName = DB::getDatabaseName();
        $dbSize = DB::select("
            SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024/ 1024, 2) AS size_gb
            FROM information_schema.tables
            WHERE table_schema = ?
        ", [$databaseName])[0]->size_gb;

        
        
        $tables = DB::select("SHOW TABLES");
        $key = 'Tables_in_' . $databaseName;
        $tenantUsage = [];

        foreach ($tables as $tableObj) {
            $tableName = $tableObj->$key;

            if (Schema::hasColumn($tableName, 'tenant_id')) {
                $tableSizeResult = DB::selectOne("
                    SELECT (data_length + index_length) AS total_size
                    FROM information_schema.tables
                    WHERE table_schema = ? AND table_name = ?
                ", [$databaseName, $tableName]);

                $tableSizeBytes = $tableSizeResult->total_size ?? 0;

                $rows = DB::table($tableName)
                    ->select('tenant_id', DB::raw('COUNT(*) as count'))
                    ->groupBy('tenant_id')
                    ->get();

                $totalRows = $rows->sum('count');

                if ($totalRows > 0) {
                    foreach ($rows as $row) {
                        $tenantId = $row->tenant_id;
                        $proportionalBytes = ($row->count / $totalRows) * $tableSizeBytes;

                        if (!isset($tenantUsage[$tenantId])) {
                            $tenantUsage[$tenantId] = 0;
                        }

                        $tenantUsage[$tenantId] += $proportionalBytes;
                    }
                }
            }
        }

        $tenantModels = Tenant::whereIn('tenant_id', array_keys($tenantUsage))->get()->keyBy('tenant_id');

        $topTenants = collect($tenantUsage)
            ->sortDesc()
            ->take(5)
            ->map(function ($bytes, $tenantId) use ($tenantModels) {
                $tenant = $tenantModels[$tenantId] ?? null;

                return [
                    'tenant_id' => $tenantId,
                    'name' => $tenant?->name ?? 'Unknown',
                    'db_size_gb' => round($bytes / (1024 ** 3), 2), // Convert bytes → GB
                ];
            });



        // 📌 Tenant Growth - last 6 months
        $monthlyGrowth = Tenant::selectRaw('MONTH(created_at) as month, COUNT(*) as count')
            ->where('created_at', '>=', now()->subMonths(6)->startOfMonth())
            ->groupBy('month')
            ->pluck('count', 'month')
            ->toArray();

        // 📌 Recent Requests Today
        $recentRequests = TenantRequest::whereDate('created_at', Carbon::today())->get();

        return view('admin.dashboard', compact(
            'totalRequests',
            'pendingRequests',
            'activeTenants',
            'dbSize',
            'topTenants',
            'monthlyGrowth',
            'recentRequests'
        ));
    }
}
