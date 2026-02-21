<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use App\Models\TenantRequest;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Log;
use App\Models\Notification;
use App\Models\Tenant;
use App\Models\BankDetail;
use App\Models\Payment;
use App\Mail\NewPasswordMail; 
use App\Mail\PasswordResetOtpMail; 
use App\Models\Package;
use App\Models\SuperAdminSetting;
use Illuminate\Validation\Rule;
use App\Mail\TenantRequestConfirmation;
use App\Mail\TenantRequestReceived;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    
    public function loginPage() {
        return view('auth.login');
    }

    // public function registerPage()
    // {
    //     // Fetch plans for the slider display
    //     $plans = Package::where('is_active', true)->orderBy('price')->get()->groupBy('type');
    //     $planTypes = ['monthly', 'annual', 'lifetime'];
    //     foreach ($planTypes as $type) {
    //         if (!isset($plans[$type])) {
    //             $plans[$type] = collect();
    //         }
    //     }

    //     // ✅ UPDATED: Fetch a comprehensive plan list for BOTH the existing JS and the new modal JS
    //     $allPlans = Package::where('is_active', true)->get()->mapWithKeys(function ($plan) {
    //         // Create a summary list for the existing JS
    //         $summaryFeatures = ['Dashboard & Settings Access'];
    //         if ($plan->rolebased_admin_limit !== 'none') {
    //             $summaryFeatures[] = ucfirst(str_replace('_', ' ', $plan->rolebased_admin_limit)) . ' Role Admins';
    //         }
    //         $summaryFeatures = array_merge($summaryFeatures, array_slice($plan->permissions, 0, 2));

    //         return [$plan->id => [
    //             'id' => $plan->id,
    //             'name' => $plan->name,
    //             'description' => $plan->description, // New
    //             'currency' => $plan->currency, // New
    //             'price' => (int)$plan->price,
    //             'features' => $summaryFeatures, // For the summary card
    //             'type' => $plan->type, // For the modal
    //             'rolebased_admin_limit' => $plan->rolebased_admin_limit, // For the modal
    //             'permissions' => $plan->permissions, // FULL list for the modal
    //         ]];
    //     });

    //     return view('auth.register', compact('plans', 'allPlans'));
    // }
    

    public function login(Request $request) {
        $credentials = $request->only('email', 'password');
        $remember = $request->has('remember'); // ✅ Get remember checkbox state

        // Fetch user by lowercase email
        //logs in the user with the real email stored in db, eliminating case insensitive.
        $user = User::whereRaw('BINARY `email` = ?', [$credentials['email']])->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return back()->withErrors(['email' => 'Invalid credentials']);
        }

        // ✅ Check if the user is under a tenant and if that tenant is suspended
        if ($user->tenant_id) {
            $tenant = \App\Models\Tenant::where('tenant_id', $user->tenant_id)->first();

            if ($tenant && $tenant->status === 'suspended') {
                return back()->withErrors([
                    'email' => 'Your tenant account is suspended. Please contact your administrator.'
                ]);
            }
        }

        // ✅ Proceed with Laravel login flow
        // Auth::login($user);
        Auth::login($user, $remember); // ✅ <-- Remember enabled
        $request->session()->regenerate();

        // 🔁 Keep the original redirect logic
        return redirect('/dashboard');
    }




    // public function register(Request $r)
    // {
    //     $r->validate([
    //         'name' => 'required|string|max:255',
    //         'email' => 'required|email|unique:tenant_requests|unique:users,email',
    //         'chosen_plan' => ['required', Rule::exists('packages', 'id')],
    //         'terms' => 'accepted',
    //         'country_code' => 'required|string|max:10', // For storing the dial code
    //         'country' => 'required|string|size:2', // For validation (e.g., 'LK', 'IN')
    //         'phone' => ['required', 'phone:country'], // Validate 'phone' against 'country' field
    //     ]);

    //     $package = Package::findOrFail($r->chosen_plan);

    //     // Combine country code and phone for storage
    //     $fullPhoneNumber = $r->country_code . ltrim($r->phone, '0');

    //     $tenantRequest = TenantRequest::create([
    //         'name' => $r->name,
    //         'email' => $r->email,
    //          'phone' => $fullPhoneNumber, // Save the combined phone number
    //         'package_id' => $package->id,
    //     ]);

    //     Notification::create([
    //         'type' => 'tenant_request',
    //         'message' => 'New request from <strong>' . $r->name . '</strong> for the <strong>' . $package->name . '</strong> plan.',
    //         'link' => '/admin/tenant-requests',
    //     ]);

    //     try {
    //         $adminSettings = SuperAdminSetting::first();
    //         $adminContact = [
    //             'email' => $adminSettings->app_email ?? 'admin@example.com',
    //             'phone' => $adminSettings->app_phone ?? null,
    //         ];
    //         Mail::to($tenantRequest->email)->send(new TenantRequestConfirmation($tenantRequest, $package, $adminContact));
    //     } catch (\Exception $e) {
    //         Log::error('Failed to send tenant request confirmation email: ' . $e->getMessage());
    //     }

    //     // NEW: Send the notification email to the Super Admin
    //     try {
    //         $adminSettings = SuperAdminSetting::first();
    //         if ($adminSettings && $adminSettings->app_email) {
    //             Mail::to($adminSettings->app_email)->send(new TenantRequestReceived($tenantRequest));
    //         }
    //     } catch (\Exception $e) {
    //         Log::error('Failed to send new tenant request email to admin: ' . $e->getMessage());
    //     }

    //     return back()->with('status', 'Request submitted! Please check your email for payment instructions to complete your registration.');
    // }

    
    public function logout(Request $request)
    {
        Log::info('Logout called', [
            'session' => $request->session()->all(),
            'current_route' => $request->route()->getName(),
        ]);

        if (Session::has('impersonated_tenant_id')) {
            Log::info('Exiting impersonation');
            Session::forget('impersonated_tenant_id');
            Session::forget('impersonated_tenant_name');
            return redirect()->route('admin.tenants')->with('success', 'Exited tenant view.');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        Log::info('User logged out, redirecting...');

        if ($request->routeIs('admin.*')) {
            return redirect()->route('admin.login');
        }

        return redirect()->route('login');
    }


     /**
     * Display the form to request a password reset link.
     */
    public function showForgotPasswordForm()
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     * Step 1: Validate email and send OTP.
     */
    public function sendPasswordResetOtp(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        // Since the user is not logged in, we must bypass the HasTenantScope
        // to find the tenant by their email across the entire system.
        $tenant = Tenant::withoutGlobalScope('tenant')
                        ->where('email', $request->email)
                        ->first();

        if (!$tenant) {
            return back()->withErrors(['email' => 'No account found with that email address.']);
        }

        if ($tenant->status === 'suspended') {
            return back()->withErrors(['email' => 'This tenant account is suspended. Please contact support.']);
        }

        // Generate and store OTP
        $otp = random_int(100000, 999999);
        $request->session()->put('password_reset_otp', $otp);
        $request->session()->put('password_reset_email', $request->email);

        // Send OTP email
        try {
            Mail::to($request->email)->send(new PasswordResetOtpMail($otp));
        } catch (\Exception $e) {
            Log::error('Mail sending failed for password reset OTP: ' . $e->getMessage());
            return back()->withErrors(['email' => 'Could not send OTP email. Please try again later.']);
        }

        return redirect()->route('password.otp.form')->with('status', 'An OTP has been sent to your email address.');
    }

    /**
     * Display the OTP verification form.
     */
    public function showOtpForm()
    {
        // Redirect if the user hasn't started the process
        if (!session()->has('password_reset_email')) {
            return redirect()->route('password.request');
        }

        return view('auth.verify-otp');
    }

    /**
     * Step 2: Verify OTP and reset the password.
     */
    public function verifyOtpAndResetPassword(Request $request)
    {
        $request->validate([
            'otp' => 'required|numeric|digits:6',
        ]);

        if (!$request->session()->has('password_reset_otp') || !$request->session()->has('password_reset_email')) {
            return redirect()->route('password.request')->withErrors(['otp' => 'Your session has expired. Please try again.']);
        }

        if ($request->otp != $request->session()->get('password_reset_otp')) {
            return back()->withErrors(['otp' => 'The OTP you entered is incorrect.']);
        }

        // OTP is correct, proceed to reset password
        $email = $request->session()->get('password_reset_email');
        $newPassword = Str::random(12); // Generate a secure, random 12-character password

        // Find the primary admin user for the tenant.
        // Again, we bypass the global scope as no one is logged in.
        $user = User::withoutGlobalScope('tenant')
                    ->where('email', $email)
                    ->where('role', 'admin') // Assuming the main tenant contact is the 'admin' role
                    ->first();

        if (!$user) {
            // This is an edge case, but good to handle.
            return redirect()->route('password.request')->withErrors(['email' => 'Could not find the associated user account.']);
        }
        
        // Update the user's password and set the change flag
        $user->password = Hash::make($newPassword);
        $user->password_change_required = 1;
        $user->save();

        // Note: The 'tenants' table does not have a password column, so we only update the 'users' table.
        // This is the correct approach.

        // Send the new password to the user
        try {
            Mail::to($email)->send(new NewPasswordMail($newPassword));
        } catch (\Exception $e) {
            Log::error('Mail sending failed for new password: ' . $e->getMessage());
            // Even if mail fails, the password is changed. We should inform them to try again.
            return redirect()->route('login')->withErrors(['email' => 'Password was reset, but we failed to email it. Please request a new one.']);
        }

        // Clean up the session
        $request->session()->forget(['password_reset_otp', 'password_reset_email']);

        return redirect()->route('login')->with('status', 'Password successfully reset! Your new temporary password has been sent to your email.');
    }




    // =======================================================================
    // --- ✅ REVISED & ROBUST MULTI-STEP REGISTRATION LOGIC ---
    // =======================================================================

    /**
     * ✅ NEW METHOD
     * Clears the session and starts a completely new registration flow.
     * The main "Sign Up" button should link to this route.
     */
    public function startNewRegistration(Request $request)
    {
        $this->clearRegistrationSession($request);
        return redirect()->route('register');
    }

    /**
     * ✅ UPDATED METHOD
     * Displays the registration form. Now with robust session clearing.
     */
    public function showRegistrationForm(Request $request)
    {
        // A user visiting with a 'plan' query parameter ALWAYS indicates the start of a new flow.
        // This is the primary rule that fixes the stale session bug when choosing from the welcome page.
        if ($request->has('plan')) {
            $this->clearRegistrationSession($request);
            // After clearing, set the new preselected plan.
            if (Package::where('id', $request->query('plan'))->exists()) {
                $request->session()->put('preselected_plan_id', $request->query('plan'));
            }
        }

        // Fetch data for the view
        $plans = Package::where('is_active', true)->orderBy('price')->get()->groupBy('type');
        $allPlans = Package::where('is_active', true)->get()->keyBy('id');
        $bankDetails = BankDetail::where('is_active', true)->get();

        $planTypes = ['monthly', 'annual', 'lifetime'];
        foreach ($planTypes as $type) {
            if (!isset($plans[$type])) {
                $plans[$type] = collect();
            }
        }

        return view('auth.register', compact('plans', 'allPlans', 'bankDetails'));
    }

    
    /**
     * ✅ ENHANCED METHOD
     * Processes Step 1 and now ALWAYS proceeds to Step 2.
     */
    public function processStep1Details(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email|unique:tenants,email|unique:tenant_requests,email',
            'country_code' => 'required|string|max:10',
            'country' => 'required|string|size:2',
            'phone' => 'required|phone:country',
            'terms' => 'accepted',
        ]);

        if ($validator->fails()) {
            return redirect()->route('register')->withErrors($validator)->withInput();
        }

        // Safely get existing session data or start a new array
        $registrationData = $request->session()->get('registration_data', []);

        $registrationData['user'] = [
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->country_code . ltrim($request->phone, '0'),
        ];

        // --- ENHANCEMENT LOGIC ---
        // Always go to step 2 after step 1 is complete.
        $registrationData['current_step'] = 2;

        // If a plan was pre-selected from the welcome page, carry its ID over to be displayed in step 2.
        if ($request->session()->has('preselected_plan_id')) {
            $registrationData['plan_id'] = $request->session()->get('preselected_plan_id');
            $request->session()->forget('preselected_plan_id'); // Clean up the temporary key
        }
        // --- END ENHANCEMENT LOGIC ---

        $request->session()->put('registration_data', $registrationData);

        return redirect()->route('register');
    }


    public function processStep2Plan(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'chosen_plan' => 'required|exists:packages,id',
        ]);

        if ($validator->fails()) {
            return redirect()->route('register')->withErrors($validator)->withInput();
        }

        $registrationData = $request->session()->get('registration_data');
        if (!$registrationData || !isset($registrationData['user'])) {
            return redirect()->route('register')->with('error', 'Please complete your details on Step 1 first.');
        }

        $registrationData['plan_id'] = $request->chosen_plan;
        
        // ✅ --- NEW LOGIC BRANCH ---
        $settings = SuperAdminSetting::first();
        
        // If payment gateway is DISABLED, skip payment steps and create the request directly.
        if ($settings && !$settings->payment_gateway_enabled) {
            
            // This helper method (we will create it below) handles the request creation.
            $this->createTenantRequestFromSession($registrationData, $request);

            // Redirect to login with a specific message.
            return redirect()->route('login')->with('status', 'Your request has been submitted successfully! We will contact you shortly to complete the setup.');

        } else { // Otherwise, proceed to the payment step as normal.
            
            $registrationData['current_step'] = 3;
            $request->session()->put('registration_data', $registrationData);
            return redirect()->route('register');
        }
    }


    public function processBankTransfer(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'payment_slip' => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ]);

        if ($validator->fails()) {
            return redirect()->route('register')->withErrors($validator)->withInput();
        }

        $registrationData = $request->session()->get('registration_data');
        if (!$registrationData || $registrationData['current_step'] < 3) {
             return redirect()->route('register')->with('error', 'Your session seems to have expired. Please start over.');
        }

        $path = $request->file('payment_slip')->store('payment_slips', 'private');

        $registrationData['payment'] = [
            'method' => 'bank_transfer',
            'slip_path' => $path,
        ];
        $registrationData['current_step'] = 4;
        $request->session()->put('registration_data', $registrationData);

        return redirect()->route('register');
    }

    /**
     * ✅ MODIFIED: Prepares data and redirects to the Payhere checkout page.
     */
    public function processCardPayment(Request $request)
    {
        $registrationData = $request->session()->get('registration_data');
        if (!$registrationData || $registrationData['current_step'] < 3) {
            return redirect()->route('register')->with('error', 'Your session seems to have expired. Please start over.');
        }

        $plan = Package::findOrFail($registrationData['plan_id']);
        $user = $registrationData['user'];
        $order_id = uniqid(); // A unique ID for this transaction

        // Save the order_id to the session so we can verify it on return
        $registrationData['payment_order_id'] = $order_id;
        $request->session()->put('registration_data', $registrationData);

        // --- Payhere Hash Calculation ---
        $merchant_id = env('PAYHERE_MERCHANT_ID');
        $merchant_secret = env('PAYHERE_MERCHANT_SECRET');
        $amount = $plan->price;
        $currency = $plan->currency;

        $hash = strtoupper(
            md5(
                $merchant_id .
                $order_id .
                number_format($amount, 2, '.', '') .
                $currency .
                strtoupper(md5($merchant_secret))
            )
        );
        // --- End of Hash Calculation ---

        $paymentData = [
            'sandbox' => env('PAYHERE_SANDBOX', true),
            'merchant_id' => $merchant_id,
            'return_url' => route('register.payment.success'),
            'cancel_url' => route('register.payment.cancel'),
            'notify_url' => '', // We handle confirmation on the return_url for this workflow
            'order_id' => $order_id,
            'items' => $plan->name . ' Plan',
            'amount' => number_format($amount, 2, '.', ''),
            'currency' => $currency,
            'first_name' => $user['name'],
            'last_name' => '', // Optional
            'email' => $user['email'],
            'phone' => $user['phone'],
            'address' => 'N/A',
            'city' => 'N/A',
            'country' => 'Sri Lanka',
            'hash' => $hash,
        ];

        return view('auth.payhere-checkout', ['paymentData' => $paymentData]);
    }
    
    /**
     * ✅ NEW: Handles the successful return from Payhere.
     */
    public function payhereSuccess(Request $request)
    {
        $registrationData = $request->session()->get('registration_data');
        
        // Basic validation: check for session and if the order ID from Payhere matches our session
        if (!$registrationData || $request->input('order_id') !== $registrationData['payment_order_id']) {
            return redirect()->route('register')->with('error', 'Invalid payment session or mismatched order ID.');
        }

        // The payment is considered successful at this point for the registration flow
        $registrationData['payment'] = [
            'method' => 'card',
            'transaction_id' => $request->input('order_id'), // Use Payhere's order ID as the transaction ID
            'gateway_response' => json_encode($request->all()), // Store all return data from Payhere
        ];
        $registrationData['current_step'] = 4; // Move to the final summary step
        
        // Clean up the temporary order ID
        unset($registrationData['payment_order_id']); 
        
        $request->session()->put('registration_data', $registrationData);

        return redirect()->route('register');
    }

    public function paymentSuccess(Request $request)
    {
        $registrationData = $request->session()->get('registration_data');
        if (!$registrationData) {
            return redirect()->route('register')->with('error', 'Invalid payment session.');
        }

        $registrationData['payment'] = [
            'method' => 'card',
            'transaction_id' => 'MOCK-' . strtoupper(Str::random(12)),
            'gateway_response' => json_encode(['status' => 'success', 'mock' => true]),
        ];
        $registrationData['current_step'] = 4;
        $request->session()->put('registration_data', $registrationData);

        return redirect()->route('register');
    }

    public function paymentCancel(Request $request)
    {
        $registrationData = $request->session()->get('registration_data', []);
        $registrationData['current_step'] = 3;
        $request->session()->put('registration_data', $registrationData);

        return redirect()->route('register', ['from_payment' => '1'])->with('error', 'Payment was cancelled. Please try again.');
    }



    public function finalizeRegistration(Request $request)
    {
        $data = $request->session()->get('registration_data');
        if (!$data || !isset($data['current_step']) || $data['current_step'] < 4) {
            return redirect()->route('register')->with('error', 'Your session has expired. Please start over.');
        }

        // The creation logic is now moved to the helper method.
        $this->createTenantRequestFromSession($data, $request);

        return redirect()->route('login')->with('status', 'Your request has been submitted successfully! We will review it and notify you via email once your account is approved.');
    }

    /**
     * ✅ --- NEW REFACTORED HELPER METHOD ---
     * Creates a TenantRequest and associated records from session data.
     * This avoids code duplication.
     */
    // private function createTenantRequestFromSession(array $data, Request $request): void
    // {
    //     if (TenantRequest::where('email', $data['user']['email'])->exists()) {
    //         $this->clearRegistrationSession($request);
    //         // We don't redirect from here, the calling method handles it.
    //         return;
    //     }

    //     $package = Package::findOrFail($data['plan_id']);

    //     // Determine payment status based on whether payment data exists in the session.
    //     $paymentStatus = 'not_required';
    //     if (isset($data['payment'])) {
    //         $paymentStatus = $data['payment']['method'] === 'card' ? 'paid' : 'verification_pending';
    //     }

    //     $tenantRequest = TenantRequest::create([
    //         'name' => $data['user']['name'],
    //         'email' => $data['user']['email'],
    //         'phone' => $data['user']['phone'],
    //         'package_id' => $package->id,
    //         'payment_status' => $paymentStatus,
    //     ]);

    //     // Only create a Payment record if payment was actually processed.
    //     if (isset($data['payment'])) {
    //         Payment::create([
    //             'tenant_request_id' => $tenantRequest->id,
    //             'transaction_id' => $data['payment']['transaction_id'] ?? 'BANK-' . strtoupper(Str::random(12)),
    //             'amount' => $package->price,
    //             'currency' => $package->currency,
    //             'method' => $data['payment']['method'],
    //             'status' => $data['payment']['method'] === 'card' ? 'completed' : 'pending',
    //             'gateway_response' => $data['payment']['gateway_response'] ?? null,
    //             'payment_slip_path' => $data['payment']['slip_path'] ?? null,
    //             'paid_at' => $data['payment']['method'] === 'card' ? now() : null,
    //         ]);
    //     }

    //     // Email and Notification logic remains the same.
    //     try {
    //         $adminSettings = SuperAdminSetting::first();
    //         $adminEmail = $adminSettings->app_email ?? config('mail.from.address');
    //         Mail::to($adminEmail)->send(new TenantRequestReceived($tenantRequest));
    //         // You might want to create a different confirmation email for payment-skipped requests
    //         // but for now, the existing one will work.
    //     } catch (\Exception $e) {
    //         Log::error('Registration emails failed to send: ' . $e->getMessage());
    //     }

    //     Notification::create([
    //         'type' => 'tenant_request',
    //         'message' => 'New request from <strong>' . $tenantRequest->name . '</strong>. Payment: ' . str_replace('_', ' ', $tenantRequest->payment_status) . '.',
    //         'link' => '/admin/tenant-requests',
    //     ]);
        
    //     $this->clearRegistrationSession($request);
    // }
    /**
     * ✅ REVISED & FIXED HELPER METHOD
     * Creates a TenantRequest, associated records, and sends the correct emails.
     */
    private function createTenantRequestFromSession(array $data, Request $request): void
    {
        if (TenantRequest::where('email', $data['user']['email'])->exists()) {
            $this->clearRegistrationSession($request);
            return;
        }

        $package = Package::findOrFail($data['plan_id']);

        // Determine payment status based on whether payment data exists in the session.
        $paymentStatus = 'not_required'; // Default for gateway-off scenario
        if (isset($data['payment'])) {
            $paymentStatus = $data['payment']['method'] === 'card' ? 'paid' : 'verification_pending';
        }

        $tenantRequest = TenantRequest::create([
            'name'           => $data['user']['name'],
            'email'          => $data['user']['email'],
            'phone'          => $data['user']['phone'],
            'package_id'     => $package->id,
            'payment_status' => $paymentStatus,
        ]);

        // Only create a Payment record if payment was actually processed.
        if (isset($data['payment'])) {
            Payment::create([
                'tenant_request_id' => $tenantRequest->id,
                'transaction_id'    => $data['payment']['transaction_id'] ?? 'BANK-' . strtoupper(Str::random(12)),
                'amount'            => $package->price,
                'currency'          => $package->currency,
                'method'            => $data['payment']['method'],
                'status'            => $data['payment']['method'] === 'card' ? 'completed' : 'pending',
                'gateway_response'  => $data['payment']['gateway_response'] ?? null,
                'payment_slip_path' => $data['payment']['slip_path'] ?? null,
                'paid_at'           => $data['payment']['method'] === 'card' ? now() : null,
            ]);
        }
        
        // ✅ FIX 1: Refresh the model to load all data and relationships correctly.
        // This ensures the `payment_status` and `package` are available in the emails.
        $tenantRequest->refresh();

        // ✅ FIX 2: Send emails to BOTH admin and the user.
        try {
            $adminSettings = SuperAdminSetting::first();
            $adminEmail = $adminSettings->app_email ?? config('mail.from.address');
            $adminContact = [
                'email' => $adminSettings->app_email ?? 'support@example.com',
                'phone' => $adminSettings->app_phone ?? null,
            ];

            // Email to Admin
            Mail::to($adminEmail)->send(new TenantRequestReceived($tenantRequest));
            
            // Email to Tenant
            Mail::to($tenantRequest->email)->send(new TenantRequestConfirmation($tenantRequest, $package, $adminContact));

        } catch (\Exception $e) {
            Log::error('Registration emails failed to send for tenant request ID ' . $tenantRequest->id . ': ' . $e->getMessage());
        }

        Notification::create([
            'type'    => 'tenant_request',
            'message' => 'New request from <strong>' . $tenantRequest->name . '</strong>. Payment: ' . str_replace('_', ' ', $tenantRequest->payment_status) . '.',
            'link'    => '/admin/tenant-requests',
        ]);
        
        $this->clearRegistrationSession($request);
    }


    /**
     * ✅ NEW METHOD
     * Handles the "Back" button click in the registration form.
     */
    public function goBack(Request $request)
    {
        $registrationData = $request->session()->get('registration_data');

        // Check if session data exists and the step is not the first one
        if ($registrationData && isset($registrationData['current_step']) && $registrationData['current_step'] > 1) {
            
            // Decrement the current step
            $registrationData['current_step']--;

            // Save the updated data back to the session
            $request->session()->put('registration_data', $registrationData);
        }

        // Redirect back to the registration page to show the previous step
        return redirect()->route('register');
    }

    private function clearRegistrationSession(Request $request): void
    {
        $request->session()->forget('registration_data');
        $request->session()->forget('preselected_plan_id');
    }

}


