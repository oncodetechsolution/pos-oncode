<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\BankDetail;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BankDetailsController extends Controller
{
    public function index()
    {
        $bankDetails = BankDetail::latest()->get();
        return view('admin.bank-details', compact('bankDetails'));
    }

    // public function store(Request $request)
    // {
    //     $request->validate([
    //         'bank_name' => 'required|string|max:255',
    //         'account_name' => 'required|string|max:255',
    //         'account_number' => 'required|string|max:255',
    //         'branch_name' => 'required|string|max:255',
    //         'swift_code' => 'nullable|string|max:255',
    //         // 'is_active' => 'sometimes|boolean',
    //     ]);

    //     // BankDetail::create($request->all());
    //     // ✅ BUG FIX: Manually handle the checkbox data
    //     $data = $request->except('is_active');
    //     $data['is_active'] = $request->has('is_active'); // This will be true if checked, false if not

    //     BankDetail::create($data);

    //     return redirect()->route('admin.bank-details.index')->with('success', 'Bank account added successfully.');
    // }

    // public function update(Request $request, BankDetail $bankDetail)
    // {
    //     $request->validate([
    //         'bank_name' => 'required|string|max:255',
    //         'account_name' => 'required|string|max:255',
    //         'account_number' => 'required|string|max:255',
    //         'branch_name' => 'required|string|max:255',
    //         'swift_code' => 'nullable|string|max:255',
    //         // 'is_active' => 'sometimes|boolean',
    //     ]);

    //     // $bankDetail->update($request->all());
    //     // ✅ BUG FIX: Manually handle the checkbox data before updating
    //     $data = $request->except('is_active');
    //     $data['is_active'] = $request->has('is_active'); // This will be true if checked, false if not

    //     $bankDetail->update($data);

    //     return redirect()->route('admin.bank-details.index')->with('success', 'Bank account updated successfully.');
    // }

    public function store(Request $request)
    {
        $request->validate([
            'bank_name' => 'required|string|max:255',
            'account_name' => ['required', 'string', 'max:255', 'regex:/^[\pL\s\-]+$/u'],
            'account_number' => [
                'required',
                'string',
                'max:255',
                // This rule ensures the account_number is unique for the given bank_name.
                Rule::unique('bank_details')->where(function ($query) use ($request) {
                    return $query->where('bank_name', $request->bank_name);
                }),
            ],
            'branch_name' => 'required|string|max:255',
            'swift_code' => 'nullable|string|alpha_num|size:8,11', // SWIFT codes are 8 or 11 characters
        ]);

        $data = $request->except('is_active');
        $data['is_active'] = $request->has('is_active');

        BankDetail::create($data);

        return redirect()->route('admin.bank-details.index')->with('success', 'Bank account added successfully.');
    }

    public function update(Request $request, BankDetail $bankDetail)
    {
        $request->validate([
            'bank_name' => 'required|string|max:255',
            'account_name' => ['required', 'string', 'max:255', 'regex:/^[\pL\s\-]+$/u'],
            'account_number' => [
                'required',
                'string',
                'max:255',
                // This rule is the same as above but ignores the current record being edited.
                Rule::unique('bank_details')->where(function ($query) use ($request) {
                    return $query->where('bank_name', $request->bank_name);
                })->ignore($bankDetail->id),
            ],
            'branch_name' => 'required|string|max:255',
            'swift_code' => 'nullable|string|alpha_num|size:8,11',
        ]);

        $data = $request->except('is_active');
        $data['is_active'] = $request->has('is_active');

        $bankDetail->update($data);

        return redirect()->route('admin.bank-details.index')->with('success', 'Bank account updated successfully.');
    }

    public function destroy(BankDetail $bankDetail)
    {
        $bankDetail->delete();
        return redirect()->route('admin.bank-details.index')->with('success', 'Bank account deleted successfully.');
    }
}