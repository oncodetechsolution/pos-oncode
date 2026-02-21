<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use App\Models\Notification;

class SubAdminController extends Controller
{
    
    public function index()
    {
        $tenantUserId = auth()->id(); // default for logged-in tenant

        // Resolve correct tenant user ID while impersonating
        if (session()->has('impersonated_tenant_id') && !auth()->check()) {
            $tenantUser = \App\Models\User::where('tenant_id', session('impersonated_tenant_id'))
                            ->where('role', 'admin')
                            ->first();

            $tenantUserId = $tenantUser?->id ?? null;
        }

        if (!$tenantUserId) {
            abort(403, 'Unable to determine tenant for subadmins');
        }

        $subadmins = User::where('created_by', $tenantUserId)
                        ->where('role', 'subadmin')
                        ->get();

        return view('subadmins.index', compact('subadmins'));
    }



    public function create() {

        return view('subadmins.create');
    }


     public function store(Request $request) {

        $tenantAdmin = auth()->user();
        $package = $tenantAdmin->tenant->package;

        // Determine the limit from the package
        $limit = 0;
        if ($package->rolebased_admin_limit === 'upto_3') $limit = 3;
        if ($package->rolebased_admin_limit === 'upto_5') $limit = 5;
        if ($package->rolebased_admin_limit === 'upto_10') $limit = 10;
        
        // Count existing sub-admins
        $currentSubAdmins = User::where('created_by', $tenantAdmin->id)->where('role', 'subadmin')->count();

        // Enforce the limit
        if ($currentSubAdmins >= $limit) {
            return back()->withErrors(['limit' => 'You have reached the maximum number of sub-admins (' . $limit . ') for your current plan.']);
        }
        
        $request->validate([
            'name' => 'required',
            'email' => 'required|email|unique:users',
            'password' => 'required|confirmed|min:6',
            // 'permissions' => 'required|array',
            'permissions' => 'nullable|array', // Changed to nullable
        ]);

        $tenantName = strtolower(str_replace(' ', '', auth()->user()->name)); // e.g. tenantx

        if (!str_contains(strtolower(str_replace(' ', '', $request->name)), $tenantName)) {
            return back()->withErrors(['name' => 'Subadmin name must contain your tenant name: ' . auth()->user()->name])->withInput();
        }

        if (!str_contains(strtolower(str_replace(['@', '.', '_', '-', '+'], '', $request->email)), $tenantName)) {
            return back()->withErrors(['email' => 'Subadmin email must include your tenant name: ' . $tenantName])->withInput();
        }

        // ✅ START: NEW PERMISSION HANDLING LOGIC
        $permissions = $request->input('permissions', []);
        if (in_array('cashier', $permissions)) {
            // If 'cashier' is selected, force permissions to be only 'cashier', 'billing', and 'purchase'.
            $finalPermissions = ['cashier', 'billing', 'purchase'];
        } else {
            // Otherwise, use the permissions as selected by the user.
            $finalPermissions = $permissions;
        }

        if (empty($finalPermissions)) {
             return back()->withErrors(['permissions' => 'At least one permission must be selected.'])->withInput();
        }
        // ✅ END: NEW PERMISSION HANDLING LOGIC


        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'subadmin',
            'created_by' => auth()->id(),
            // 'permissions' => $request->permissions,
            'permissions' => $finalPermissions, // Use the processed permissions
        ]);

            Notification::create([
            'type' => 'subadmin_created',
            'message' => 'Tenant <strong>' . auth()->user()->name . '</strong> created a new subadmin <strong>' . $request->name . '</strong>.',
            // 'link' => route('admin.tenants'), // or a relevant route
            'link' => '/admin/tenants', // ✅ relative path
        ]);

        return redirect()->route('subadmins.index')->with('success', 'Subadmin created successfully.');
    }


    public function edit($id)
    {
        $subadmin = User::where('id', $id)->where('role', 'subadmin')->where('created_by', auth()->id())->firstOrFail();
        return view('subadmins.create', compact('subadmin')); // use same create view
    }

    

public function update(Request $request, $id)
{
    $subadmin = User::where('id', $id)
        ->where('role', 'subadmin')
        ->where('created_by', auth()->id())
        ->firstOrFail();

    $request->validate([
        'name' => 'required',
        'email' => 'required|email|unique:users,email,' . $id,
        'permissions' => 'required|array',
    ]);

    $tenantName = strtolower(str_replace(' ', '', auth()->user()->name));

    if (!str_contains(strtolower(str_replace(' ', '', $request->name)), $tenantName)) {
        return back()->withErrors(['name' => 'Subadmin name must contain your tenant name: ' . auth()->user()->name])->withInput();
    }

    if (!str_contains(strtolower(str_replace(['@', '.', '_', '-', '+'], '', $request->email)), $tenantName)) {
        return back()->withErrors(['email' => 'Subadmin email must include your tenant name: ' . $tenantName])->withInput();
    }

     // ✅ START: NEW PERMISSION HANDLING LOGIC (same as store)
    $permissions = $request->input('permissions', []);
    if (in_array('cashier', $permissions)) {
        $finalPermissions = ['cashier', 'billing', 'purchase'];
    } else {
        $finalPermissions = $permissions;
    }

    if (empty($finalPermissions)) {
            return back()->withErrors(['permissions' => 'At least one permission must be selected.'])->withInput();
    }
    // ✅ END: NEW PERMISSION HANDLING LOGIC

    $subadmin->name = $request->name;
    $subadmin->email = $request->email;
    // $subadmin->permissions = $request->permissions;
     $subadmin->permissions = $finalPermissions; // Use the processed permissions

    if ($request->filled('password')) {
        $request->validate([
            'password' => 'confirmed|min:6',
        ]);
        $subadmin->password = Hash::make($request->password);
    }

    $subadmin->save();

    return redirect()->route('subadmins.index')->with('success', 'Subadmin updated successfully.');
}




    public function destroy($id)
    {
        $subadmin = User::where('id', $id)->where('role', 'subadmin')->where('created_by', auth()->id())->firstOrFail();
        $subadmin->delete();
        return redirect()->route('subadmins.index')->with('success', 'Subadmin deleted successfully');
    }



}
