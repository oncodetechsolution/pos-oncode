<?php
// app/Http/Controllers/BankAccountController.php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth; // <-- Import Auth


class BankAccountController extends Controller
{
    // public function store(Request $request)
    // {
    //     $validated = $request->validate([
    //         'name' => 'required|string|max:255',
    //         // 'account_number' => 'required|string|max:255|unique:bank_accounts',
    //         'account_number' => [
    //             'required',
    //             'string',
    //             'max:255',
    //             Rule::unique('bank_accounts')->where(function ($query) {
    //                 return $query->where('tenant_id', auth()->user()->tenant_id);
    //             }),
    //         ],

    //         'account_type' => 'required|string|max:255',
    //         'opening_balance' => 'required|numeric|min:0',
    //         'description' => 'nullable|string'
    //     ]);

    //     $bankAccount = BankAccount::create($validated);

    //     return response()->json([
    //         'success' => true,
    //         'message' => 'Bank account created successfully',
    //         'account' => $bankAccount
    //     ]);
    // }

    public function store(Request $request)
    {
        $tenantId = Auth::user()->tenant_id; // Get tenant ID

        $validated = $request->validate([
            // Make the name unique per tenant for reliable lookups
            // 'name' => [
            //     'required',
            //     'string',
            //     'max:255',
            //     Rule::unique('bank_accounts')->where(function ($query) use ($tenantId) {
            //         return $query->where('tenant_id', $tenantId);
            //     }),
            // ],
            'name' => 'required|string|max:255',
            'account_number' => [
                'required',
                'string',
                'max:255',
                Rule::unique('bank_accounts')->where(function ($query) use ($tenantId) {
                    return $query->where('tenant_id', $tenantId);
                }),
            ],
            'account_type' => 'required|string|max:255',
            'opening_balance' => 'required|numeric|min:0',
            'description' => 'nullable|string'
        ]);

        // **KEY CHANGE HERE**
        // Set the available balance to the opening balance on creation.
        $validated['available_balance'] = $validated['opening_balance'];

        $bankAccount = BankAccount::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Bank account created successfully',
            'account' => $bankAccount
        ]);
    }
}