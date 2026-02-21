<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;
use App\Models\Package; // ✅ Import Package model
use App\Mail\TenantPlanChanged; // ✅ Import Mailable
use App\Models\SuperAdminSetting; // ✅ Import for admin contact
use Illuminate\Support\Facades\Mail; // ✅ Import Mail facade
use Illuminate\Support\Facades\Log; // ✅ Import Log facade

class TenantManagementController extends Controller
{
    // ✅ View the tenant management page
    public function index()
    {
        // Fetch all tenants
        // $tenants = Tenant::all();
        $tenants = Tenant::with('package')->get();
        $packages = Package::where('is_active', true)->orderBy('name')->get(); // ✅ Get all active packages

        $totalDbSizeGb = $this->getTotalDatabaseSizeGb();

        foreach ($tenants as $tenant) {
            $tenant->db_usage_gb = $this->getTenantStorageUsageGb($tenant->tenant_id);
            $tenant->total_db_size_gb = $totalDbSizeGb;
        }
        // Group subadmins by tenant_id
        $subadmins = User::where('role', 'subadmin')->get()->groupBy('tenant_id');

        return view('admin.tenant-mng', compact('tenants', 'subadmins','packages'));
    }

    /**
     * Get tenant's estimated storage usage in GB (based on tables with tenant_id).
     */
    private function getTenantStorageUsageGb($tenantId)
    {
        $totalSizeBytes = 0;

        // Get all tables in the DB
        $tables = DB::select("SHOW TABLES");
        $dbName = DB::getDatabaseName();
        $key = "Tables_in_{$dbName}";

        foreach ($tables as $tableRow) {
            $table = $tableRow->$key;

            // Check if this table has tenant_id column
            if (!Schema::hasColumn($table, 'tenant_id')) {
                continue;
            }

            // Count tenant-specific rows
            $rowCount = DB::table($table)->where('tenant_id', $tenantId)->count();

            // Fetch avg row length from info_schema
            $stats = DB::selectOne("
                SELECT AVG_ROW_LENGTH 
                FROM information_schema.tables 
                WHERE table_schema = ? AND table_name = ?
            ", [$dbName, $table]);

            if ($stats && $stats->AVG_ROW_LENGTH && $rowCount) {
                $tableSize = $stats->AVG_ROW_LENGTH * $rowCount;
                $totalSizeBytes += $tableSize;
            }
        }

        return round($totalSizeBytes / 1024 / 1024 / 1024, 4); // in GB
    }

    /**
     * Get the current total DB size in GB.
     */
    private function getTotalDatabaseSizeGb()
    {
        $result = DB::selectOne("
            SELECT SUM(data_length + index_length) AS total
            FROM information_schema.tables 
            WHERE table_schema = DATABASE()
        ");

        $totalBytes = $result->total ?? 0;
        return round($totalBytes / 1024 / 1024 / 1024, 4); // in GB
    }

    // ✅ Handle "Access Site" (impersonate tenant)
    
    public function access(Request $request)
    {
        $tenantKey = $request->input('tenant_key');

        $tenant = Tenant::where('tenant_id', $tenantKey)->first();

        if (!$tenant) {
            return redirect()->back()->with('error', 'Tenant not found.');
        }

        // ✅ Store impersonation session
        session()->put('impersonated_tenant_id', $tenant->tenant_id);
        session()->put('impersonation_mode', true);
        session()->put('impersonated_tenant_name', $tenant->name);

        return redirect()->route('dashboard')->with('success', 'Impersonating tenant: ' . $tenant->name);
    }

    

    public function clearImpersonation()
    {
        session()->forget('impersonated_tenant_id');
        session()->forget('impersonation_mode');
        session()->forget('impersonated_tenant_name');

        return redirect()->route('admin.dashboard')->with('success', 'Exited tenant view.');
    }

    public function suspendTenant(Request $request)
    {
        $tenant = Tenant::where('tenant_id', $request->input('tenant_id'))->first();

        if (!$tenant) {
            return back()->with('error', 'Tenant not found.');
        }

        $tenant->status = 'suspended';
        $tenant->save();

        return back()->with('success', 'Tenant suspended successfully.');
    }

    // public function resumeTenant(Request $request)
    // {
    //     $tenant = Tenant::where('tenant_id', $request->input('tenant_id'))->first();

    //     if (!$tenant) {
    //         return back()->with('error', 'Tenant not found.');
    //     }

    //     $tenant->status = 'active';
    //     $tenant->save();

    //     return back()->with('success', 'Tenant reactivated successfully.');
    // }
    /**
     * ✅ PROFESSIONAL UPDATE
     * This method now checks subscription validity before reactivating.
     */
    public function resumeTenant(Request $request)
    {
        $tenant = Tenant::where('tenant_id', $request->input('tenant_id'))->first();

        if (!$tenant) {
            return back()->with('error', 'Tenant not found.');
        }

        // 1. Check if the tenant has a subscription that can expire.
        // The `subscription_expires_at` will be null for 'lifetime' plans.
        if ($tenant->subscription_expires_at) {
            
            // 2. Check if the expiration date is in the past.
            if (Carbon::parse($tenant->subscription_expires_at)->isPast()) {
                // 3. If expired, DO NOT resume. Return an informative error.
                return back()->with('error', 'Cannot resume tenant. Their subscription expired on ' . $tenant->subscription_expires_at->format('M d, Y') . '. Please handle renewal first.');
            }
        }

        // 4. If the subscription is valid (or lifetime), proceed with reactivation.
        $tenant->status = 'active';
        $tenant->save();

        return back()->with('success', 'Tenant reactivated successfully.');
    }

     /**
     * ✅ NEW METHOD: Handles switching a tenant's plan.
     */
    public function switchPlan(Request $request, Tenant $tenant)
    {
        $validated = $request->validate([
            'new_package_id' => 'required|exists:packages,id',
        ]);

        $newPackage = Package::findOrFail($validated['new_package_id']);
        $oldPackageName = $tenant->package?->name; // Safely get old package name

        // Determine new subscription dates
        $subscribedAt = Carbon::now();
        $expiresAt = null;
        if ($newPackage->type === 'monthly') {
            $expiresAt = Carbon::now()->addMonth();
        } elseif ($newPackage->type === 'annual') {
            $expiresAt = Carbon::now()->addYear();
        }

        // Update the tenant's record
        $tenant->update([
            'package_id' => $newPackage->id,
            'subscribed_at' => $subscribedAt,
            'subscription_expires_at' => $expiresAt,
        ]);

        // Send notification email to the tenant
        try {
            $adminSettings = SuperAdminSetting::first();
            $adminContact = [
                'email' => $adminSettings->app_email ?? 'admin@example.com',
                'phone' => $adminSettings->app_phone ?? null,
            ];
            Mail::to($tenant->email)->send(new TenantPlanChanged($tenant, $newPackage, $oldPackageName, $adminContact));
        } catch (\Exception $e) {
            Log::error('Failed to send plan change email: ' . $e->getMessage());
            return back()->with('success', 'Plan switched successfully, but failed to send notification email.');
        }

        return back()->with('success', 'Tenant plan switched successfully and notification email sent.');
    }

}
