<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Package; // Assuming your model is named Package
use App\Models\SuperAdminSetting; // Import the settings model
use App\Traits\ManagesCurrencies;
class WelcomeController extends Controller
{
    use ManagesCurrencies;
    /**
     * Display the welcome/landing page with pricing plans and app settings.
     *
     * @return \Illuminate\View\View
     */
    // public function index()
    // {
    //     // --- Your Existing Logic for Fetching Plans ---

    //     // 1. Fetch active plans, order by price, and group by type
    //     $plans = Package::where('is_active', true)
    //                     ->orderBy('price')
    //                     ->get()
    //                     ->groupBy('type');
        
    //     // 2. Ensure all plan types exist as keys to prevent view errors
    //     $planTypes = ['monthly', 'annual', 'lifetime'];
    //     foreach ($planTypes as $type) {
    //         if (!isset($plans[$type])) {
    //             $plans[$type] = collect(); // Assign an empty collection if no plans of this type exist
    //         }
    //     }
        
    //     // 3. Prepare a key-value map of all plans for the JavaScript modal
    //     $allPlans = Package::where('is_active', true)->get()->mapWithKeys(function ($plan) {
    //         return [$plan->id => [
    //             'id' => $plan->id,
    //             'name' => $plan->name,
    //             'description' => $plan->description,
    //             'currency' => $plan->currency,
    //             'price' => (int)$plan->price,
    //             'type' => $plan->type,
    //             'rolebased_admin_limit' => $plan->rolebased_admin_limit,
    //             'permissions' => $plan->permissions,
    //         ]];
    //     });

    //     // --- ✅ NEW: Logic for WhatsApp Feature ---

    //     // 4. Fetch Super Admin settings to get the dynamic phone number
    //     $settings = SuperAdminSetting::first();
    //     $adminPhoneNumber = $settings->app_phone ?? null; // Safely get the phone number or null

    //     // --- Pass All Data to the View ---

    //     // 5. Return the welcome view with all the necessary data
    //     return view('welcome', [
    //         'plans' => $plans,
    //         'allPlans' => $allPlans,
    //         'adminPhoneNumber' => $adminPhoneNumber // Pass the phone number to the view
    //     ]);
    // }

     /**
     * Display the welcome/landing page.
     * Fetches initial plans for the default currency and a list of all available currencies.
     */
    public function index()
    {
        // ✅ 3. FIX: Get the full list of currencies from the trait, not the database.
        $allPossibleCurrencies = array_keys($this->getCurrencies());
        sort($allPossibleCurrencies);

        // ✅ 2. Set the default currency.
        $defaultCurrency = 'LKR';

        // ✅ 3. Fetch initial plans based ONLY on the default currency.
        $plans = Package::where('is_active', true)
                        ->where('currency', $defaultCurrency)
                        ->orderBy('price')
                        ->get()
                        ->groupBy('type');

        // Ensure all plan types exist as keys for the initial load
        $this->ensurePlanTypesExist($plans);

        // Fetch all plans for the modal (this can remain as is, or be filtered later if needed)
        // $allPlans = Package::where('is_active', true)->get()->mapWithKeys(function ($plan) {
        //     return [$plan->id => $plan->toArray()];
        // });
        // ✅ BUG FIX: Change this line to use keyBy('id') for consistency.
        // This ensures the data structure on initial page load is IDENTICAL
        // to the data structure returned by the getPlansByCurrency() API endpoint.
        $allPlans = Package::where('is_active', true)->get()->keyBy('id');

        // Fetch Super Admin settings for WhatsApp feature
        $settings = SuperAdminSetting::first();
        $adminPhoneNumber = $settings->app_phone ?? null;

        return view('welcome', [
            'plans' => $plans,
            'allPlans' => $allPlans,
            'adminPhoneNumber' => $adminPhoneNumber,
            'availableCurrencies' => $allPossibleCurrencies, // ✅ Pass currencies to view
            'defaultCurrency' => $defaultCurrency,      // ✅ Pass default currency to view
        ]);
    }

    /**
     * ✅ NEW METHOD: Fetch plans by currency for AJAX requests.
     * Returns plan data as JSON.
     */
    public function getPlansByCurrency($currency)
    {
        // Validate that the requested currency is one that actually exists in your packages
        $existingCurrencies = Package::where('is_active', true)->distinct()->pluck('currency');
        if (!$existingCurrencies->contains($currency)) {
            return response()->json([], 404); // Not found
        }

        $plans = Package::where('is_active', true)
                        ->where('currency', $currency)
                        ->orderBy('price')
                        ->get()
                        ->groupBy('type');
        
        $this->ensurePlanTypesExist($plans);

        // We also need to return the raw plan data for the modal
        $allPlansForCurrency = Package::where('is_active', true)
                                      ->where('currency', $currency)
                                      ->get()
                                      ->keyBy('id');

        return response()->json([
            'plans' => $plans,
            'allPlans' => $allPlansForCurrency
        ]);
    }

    /**
     * Helper function to ensure monthly, annual, lifetime keys exist on a collection.
     */
    private function ensurePlanTypesExist(&$plansCollection)
    {
        $planTypes = ['monthly', 'annual', 'lifetime'];
        foreach ($planTypes as $type) {
            if (!$plansCollection->has($type)) {
                $plansCollection[$type] = collect();
            }
        }
    }
}