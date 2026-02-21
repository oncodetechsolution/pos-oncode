<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use App\Models\SuperAdminSetting;

class SettingsController extends Controller
{
    public function index()
    {
        $setting = SuperAdminSetting::first() ?? new SuperAdminSetting(); // fetch the setting or null

        if ($setting && $setting->last_auto_backup_at) {
            $setting->last_auto_backup_at = \Carbon\Carbon::parse($setting->last_auto_backup_at);
        }

        return view('admin.settings', compact('setting'));
    }

    public function updatePaymentSettings(Request $request)
    {
        $settings = SuperAdminSetting::firstOrCreate([]);
        
        $settings->update([
            'payment_gateway_enabled' => $request->has('payment_gateway_enabled'),
        ]);

        return back()->with('success', 'Payment gateway settings updated successfully.');
    }

    public function updateProfile(Request $request)
    {
        $admin = Auth::guard('admin')->user();

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => [
                'required',
                'email',
                Rule::unique('admins')->ignore($admin->id),
            ],
        ]);

        $admin->update($validated);

        return back()->with('success', 'Profile updated successfully.');
    }

    public function updatePassword(Request $request)
    {
        
        $request->validate([
            'password' => [
                'required',
                'string',
                'min:6', //change it to 8 later
                // 'regex:/[a-z]/',      // at least one lowercase letter
                // 'regex:/[A-Z]/',      // at least one uppercase letter
                // 'regex:/[0-9]/',      // at least one digit
                'regex:/[^a-zA-Z0-9]/', // at least one non-alphanumeric character
                'regex:/[@$!%*#?&_]/', // at least one special character (✅ fixed here)
            ],
            'password_confirmation' => 'required|same:password',
        ], [
            'password.regex' => 'Password must include at least 1 uppercase letter, 1 lowercase letter, 1 number, and 1 special character.',
            'password.min' => 'Password must be at least 6 characters.',
        ]);

        $admin = Auth::guard('admin')->user();
        $admin->password = Hash::make($request->password);
        $admin->save();

        return back()->with('success', 'Password updated successfully.');
    }

    public function updateAppSettings(Request $request)
    {
        $validated = $request->validate([
            'app_name' => 'nullable|string|max:100',
            'app_phone' => 'nullable|string|max:20',
            'app_email' => 'nullable|email|max:100',
            'app_logo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048', // ✅ ADD: Logo validation
        ]);

        $settings = SuperAdminSetting::firstOrCreate(['id' => 1]);

        $settings->update([
            'app_name' => $validated['app_name'],
            'app_phone' => $validated['app_phone'],
            'app_email' => $validated['app_email'],
        ]);

        // Handle the logo upload
        if ($request->hasFile('app_logo')) {
            $settings->app_logo = file_get_contents($request->file('app_logo')->getRealPath());
            $settings->save();
        }

        return back()->with('success', 'Application settings updated successfully.');
    }

    // ✅ NEW: Method to serve the global application logo
    public function getAppLogo()
    {
        $settings = SuperAdminSetting::first();

        if ($settings && $settings->app_logo) {
            return response($settings->app_logo)->header('Content-Type', 'image/png');
        }

        // Optional: Return a default logo if none is uploaded
        // return response()->file(public_path('images/default-app-logo.png'));
        abort(404);
    }
}
