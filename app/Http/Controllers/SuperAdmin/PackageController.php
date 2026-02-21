<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Package;
use Illuminate\Validation\Rule;
use App\Traits\ManagesCurrencies;

class PackageController extends Controller
{
    use ManagesCurrencies;

   // Define available permissions centrally for consistency
    private function getAvailablePermissions()
    {
        return [
            'billing', 'purchase', 'expense', 'reports', 'inventory', 
            'supplier', 'customers', 'stock-track', 'transactions', 'bank',
             'wholesale' // ✅ ADD THIS NEW PERMISSION
        ];
    }

     // ✅ NEW: Helper function for a comprehensive list of currencies
    // private function getCurrencies()
    // {
    //     return [
    //         'USD' => 'United States Dollar', 'EUR' => 'Euro', 'GBP' => 'British Pound Sterling',
    //         'JPY' => 'Japanese Yen', 'AUD' => 'Australian Dollar', 'CAD' => 'Canadian Dollar',
    //         'CHF' => 'Swiss Franc', 'CNY' => 'Chinese Yuan', 'INR' => 'Indian Rupee',
    //         'LKR' => 'Sri Lankan Rupee', 'AED' => 'United Arab Emirates Dirham',
    //         'QAR' => 'Qatari Riyal', 'SAR' => 'Saudi Riyal', 'OMR' => 'Omani Rial',
    //         'KWD' => 'Kuwaiti Dinar', 'BHD' => 'Bahraini Dinar', 'SGD' => 'Singapore Dollar',
    //     ];
    // }


    public function index()
    {
        $packages = Package::orderBy('type')->orderBy('price')->get();
        $permissionsList = $this->getAvailablePermissions();
        $roleLimits = ['none', 'upto_3', 'upto_5', 'upto_10'];
        $currencies = $this->getCurrencies(); // ✅ Get currencies

        return view('admin.package', compact('packages', 'permissionsList', 'roleLimits', 'currencies'));
    }

    public function store(Request $request)
    {
        
        $validated = $request->validate([
            // ✅ BACKEND FIX: This rule now checks for uniqueness based on the combination of 'name' AND 'type'.
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('packages')->where('type', $request->type)
            ],
            'description' => 'nullable|string|max:500', // ✅ Add validation
            'currency' => ['required', Rule::in(array_keys($this->getCurrencies()))], // ✅ Add validation
            'type' => ['required', Rule::in(['monthly', 'annual', 'lifetime'])],
            'price' => 'required|numeric|min:0',
            'save_percentage' => 'nullable|integer|min:1|max:99', // ✅ Add validation
            'permissions' => 'nullable|array',
            'permissions.*' => ['string', Rule::in($this->getAvailablePermissions())],
            'rolebased_admin_limit' => ['required', Rule::in(['none', 'upto_3', 'upto_5', 'upto_10'])],
        ]);
        
        $validated['permissions'] = $request->input('permissions', []);
        Package::create($validated);

        return redirect()->route('admin.packages.index')->with('success', 'Package created successfully.');
    }

    // Fetches package data for the Edit modal
    public function showJson(Package $package)
    {
        return response()->json($package);
    }
    
    public function update(Request $request, Package $package)
    {
        
        $validated = $request->validate([
            // ✅ BACKEND FIX: The same composite unique rule is applied here for updates.
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('packages')->where('type', $request->type)->ignore($package->id)
            ],
            'description' => 'nullable|string|max:500', // ✅ Add validation
            'currency' => ['required', Rule::in(array_keys($this->getCurrencies()))], // ✅ Add validation
            'type' => ['required', Rule::in(['monthly', 'annual', 'lifetime'])],
            'price' => 'required|numeric|min:0',
            'save_percentage' => 'nullable|integer|min:1|max:99', // ✅ Add validation
            'permissions' => 'nullable|array',
            'permissions.*' => ['string', Rule::in($this->getAvailablePermissions())],
            'rolebased_admin_limit' => ['required', Rule::in(['none', 'upto_3', 'upto_5', 'upto_10'])],
        ]);

        $validated['permissions'] = $request->input('permissions', []);
        $package->update($validated);

        return redirect()->route('admin.packages.index')->with('success', 'Package updated successfully.');
    }
}
