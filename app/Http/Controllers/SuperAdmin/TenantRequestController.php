<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\TenantRequest;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use App\Mail\TenantApprovedMail;
use Carbon\Carbon;

class TenantRequestController extends Controller
{
    public function index() {
        // $requests = TenantRequest::latest()->get(); 
        // Fetch all for blade to filter

         // ✅ Eager load the 'payment' relationship for better performance
        $requests = TenantRequest::with('payment')
                        ->orderBy('created_at', 'desc')
                        ->get();

        return view('admin.requests', compact('requests'));
    }

    
    public function approve($id)
    {
        $r = TenantRequest::with('package')->findOrFail($id);

        // Ensure the request has a package associated with it
        if (!$r->package) {
            return back()->withErrors(['error' => 'Cannot approve request. No package is associated with it.']);
        }

        $r->update(['status' => 'approved']);

        // Determine subscription dates
        $subscribedAt = Carbon::now();
        $expiresAt = null;
        if ($r->package->type === 'monthly') {
            $expiresAt = Carbon::now()->addMonth();
        } elseif ($r->package->type === 'annual') {
            $expiresAt = Carbon::now()->addYear();
        }
        // For 'lifetime', expiresAt remains null (or you can set a far-future date like 9999-12-31)

        $tenantSlug = Str::slug($r->name) . '-' . Str::random(4);
        // $tenant = Tenant::create([
        //     'name' => $r->name,
        //     'email' => $r->email,
        //     'tenant_id' => $tenantSlug,
        //     'package_id' => $r->package_id,
        //     'subscribed_at' => $subscribedAt,
        //     'subscription_expires_at' => $expiresAt,
        // ]);

        // ✅ CRUCIAL UPDATE: Pass the phone number from the request to the new tenant.
        $tenant = Tenant::create([
            'name' => $r->name,
            'email' => $r->email,
            'phone' => $r->phone, // <-- This line is the key addition
            'tenant_id' => $tenantSlug,
            'package_id' => $r->package_id,
            'subscribed_at' => $subscribedAt,
            'subscription_expires_at' => $expiresAt,
        ]);

        $password = Str::random(10);
        $user = User::create([
            'name' => $r->name,
            'email' => $r->email,
            'password' => Hash::make($password),
            'role' => 'admin',
            'tenant_id' => $tenant->tenant_id,
            'permissions' => null, // Main admin permissions are derived from the package, not stored here.
        ]);

        Mail::to($r->email)->send(new TenantApprovedMail($user, $password));

        return back()->with('success', 'Approved & credentials emailed. Tenant account created with ' . $r->package->name . ' plan.');
    }

    public function reject($id) {
        TenantRequest::findOrFail($id)->update(['status'=>'rejected']);
        return back()->with('success','Request rejected.');
    }
}
