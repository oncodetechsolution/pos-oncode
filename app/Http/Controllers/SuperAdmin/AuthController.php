<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        return view('admin.login');
    }

    //working one before implementing case sensitive
    // public function login(Request $request)
    // {
    //     $credentials = $request->only('email', 'password');
    //      $remember = $request->has('remember'); // ✅ Check if "remember me" is checked


    //     // if (Auth::guard('admin')->attempt($credentials)) {
    //     if (Auth::guard('admin')->attempt($credentials, $remember)) {
    //         return redirect()->route('admin.dashboard');
    //     }

    //     return back()->withErrors(['email' => 'Invalid credentials']);
    // }
    public function login(Request $request)
    {
        $credentials = $request->only('email', 'password');
        $remember = $request->has('remember');

        // Manually fetch admin using case-sensitive email match
        $admin = \App\Models\Admin::whereRaw('BINARY `email` = ?', [$credentials['email']])->first();

        // Validate password
        if (!$admin || !\Illuminate\Support\Facades\Hash::check($credentials['password'], $admin->password)) {
            return back()->withErrors(['email' => 'Invalid credentials']);
        }

        // Login via guard:admin
        Auth::guard('admin')->login($admin, $remember);

        return redirect()->route('admin.dashboard');
    }


    public function logout()
    {
        Auth::guard('admin')->logout();
        return redirect()->route('admin.login');
    }
}
