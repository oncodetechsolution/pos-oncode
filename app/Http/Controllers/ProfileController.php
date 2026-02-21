<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use App\Models\ShopProfile; // ✅ ADD: Import the new model
use Illuminate\Support\Facades\Auth; // ✅ ADD: Import Auth facade
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    // Return data as JSON (optional, for API or AJAX use)
    public function show()
    {
        // $user = User::find(1); // Static for now
        $user = auth()->user(); // replace static lookup in production


        if (!$user) {
            return response()->json(['error' => 'User not found'], 404);
        }
        if (session()->has('impersonated_tenant_id')) {
            return redirect()->route('dashboard')->with('error', 'Settings access is disabled during impersonation.');
        }


        return response()->json([
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'profile_image' => $user->profile_image ?? '',
        ]);
    }

    // ✅ NEW: Return Blade profile view
    public function showPage()
    {
        // $user = User::find(1); // Replace with Auth::user() in real apps
        $user = auth()->user(); // dynamic user
        if (!$user) {
            return redirect()->back()->withErrors(['User not found']);
        }
        if (session()->has('impersonated_tenant_id')) {
            return redirect()->route('dashboard')->with('error', 'Settings access is disabled during impersonation.');
        }


        return view('pages.profile-settings', compact('user'));
    }

    // ✅ Updated: Handles Blade form submission
    public function update(Request $request)
    {
        // $user = User::find(1); // Replace with Auth::user() in real apps
        $user = auth()->user(); // ✅ dynamic user

        if (!$user) {
            return redirect()->back()->withErrors(['User not found']);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:20',
            'profile_image' => 'nullable|image|mimes:jpg,jpeg,png,webp'
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $user->name = $request->input('name');
        $user->email = $request->input('email');
        $user->phone = $request->input('phone');

        

        // if ($request->hasFile('profile_image')) {
        //     $path = $request->file('profile_image')->store('profile_images', 'public');
        //     $user->profile_image = 'storage/' . $path;
        // }

        if ($request->hasFile('profile_image')) {
            $imageContent = file_get_contents($request->file('profile_image')->getRealPath());
            $user->profile_image = $imageContent;
        }


        $user->save();

        return redirect()->route('profile-settings')->with('success', 'Profile updated successfully');
    }


    public function showSecurityPage()
    {
        if (session()->has('impersonated_tenant_id')) {
            return redirect()->route('dashboard')->with('error', 'Settings access is disabled during impersonation.');
        }

        return view('pages.security-settings');
    }

    // public function updatePassword(Request $request)
    // {
    //     $request->validate([
    //         'current_password' => 'required',
    //         'new_password' => 'required|min:6|confirmed',
    //     ]);

    //     $user = auth()->user();
    //     // $user = User::find(1); // Replace with Auth::user() in production


    //     if (!Hash::check($request->current_password, $user->password)) {
    //         return back()->with('error', 'Current password is incorrect.');
    //     }

    //     $user->password = Hash::make($request->new_password);
    //     $user->save();

    //     return back()->with('success', 'Password updated successfully.');
    // }

     /**
     * Update the user's password.
     * This method now handles both first-time forced changes and regular updates.
     */
    public function updatePassword(Request $request)
    {
        $user = Auth::user();
        $isForcedChange = $user->password_change_required;

        // ✅ FIX: The validation key MUST match your form's input name: 'new_password'.
        // The 'confirmed' rule will automatically look for a field named 'new_password_confirmation'.
        $rules = [
            'new_password' => ['required', 'string', Password::min(8), 'confirmed'],
        ];

        // This conditional logic remains the same and is correct.
        // It only requires the 'current_password' for existing users, not new ones.
        if (!$isForcedChange) {
            $rules['current_password'] = ['required', 'current_password'];
        }

        $request->validate($rules);

        // ✅ FIX: Use the correct request variable 'new_password' to hash the new password.
        $user->forceFill([
            'password' => Hash::make($request->new_password),
            'password_change_required' => false,
        ])->save();

        // This redirect logic remains the same and is correct.
        if ($isForcedChange) {
            return redirect()->route('dashboard')->with('success', 'Password updated successfully! You now have full access to the application.');
        }

        return back()->with('success', 'Password updated successfully.');
    }

    // ✅ NEW: Method to show the Shop Profile settings page
    public function showShopProfilePage()
    {
        if (session()->has('impersonated_tenant_id')) {
            return redirect()->route('dashboard')->with('error', 'Settings access is disabled during impersonation.');
        }

        // Get the current tenant's ID
        $tenantId = Auth::user()->tenant_id;

        // Find the shop profile for this tenant, or create a new empty one if it doesn't exist.
        // This ensures the form always has an object to work with.
        $shopProfile = ShopProfile::firstOrCreate(['tenant_id' => $tenantId]);

        return view('pages.shop-profile-settings', compact('shopProfile'));
    }

    // ✅ NEW: Method to update the Shop Profile
    public function updateShopProfile(Request $request)
    {
        $validated = $request->validate([
            'shop_name' => 'nullable|string|max:255',
            'shop_address' => 'nullable|string',
            'shop_phone' => 'nullable|string|max:20',
            'shop_email' => 'nullable|email|max:255',
            'shop_logo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048', // Max 2MB
        ]);

        $tenantId = Auth::user()->tenant_id;
        $shopProfile = ShopProfile::firstOrCreate(['tenant_id' => $tenantId]);

        $shopProfile->update([
            'shop_name' => $validated['shop_name'],
            'shop_address' => $validated['shop_address'],
            'shop_phone' => $validated['shop_phone'],
            'shop_email' => $validated['shop_email'],
        ]);

        if ($request->hasFile('shop_logo')) {
            $shopProfile->shop_logo = file_get_contents($request->file('shop_logo')->getRealPath());
            $shopProfile->save();
        }

        return redirect()->back()->with('success', 'Shop profile updated successfully!');
    }

    // ✅ NEW: Method to serve the shop logo image
    public function getShopLogo()
    {
        $tenantId = Auth::user()->tenant_id;
        $shopProfile = ShopProfile::where('tenant_id', $tenantId)->first();

        if ($shopProfile && $shopProfile->shop_logo) {
            return response($shopProfile->shop_logo)->header('Content-Type', 'image/png');
        }
        
        // Return a default placeholder or 404 if no logo is set
        return response()->file(public_path('images/default-logo.jpg')); // Make sure you have a default logo image
    }

}
