<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;

class StorePurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Assuming any authenticated user with permission can create a PO
    }

    public function rules(): array
    {
        $tenantId = Auth::user()->tenant_id;

        return [
            'po_number' => [
                'required',
                'string',
                'alpha_dash', // Allows letters, numbers, dashes, and underscores
                'max:255',
                // This rule checks for uniqueness only within the current tenant's records.
                Rule::unique('purchase_orders')->where('tenant_id', $tenantId)
            ],
            'order_date' => 'required|date',
            'expected_date' => 'nullable|date|after_or_equal:order_date',
            'supplier_id' => 'required|exists:suppliers,id',

            'items' => 'required|array|min:1',
            'items.*.item_code' => 'required|exists:inventories,id', // 'item_code' from frontend is inventory ID
            'items.*.quantity' => 'required|numeric|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.tax' => 'nullable|numeric|min:0',
            'items.*.discount' => 'nullable|numeric|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'po_number.unique' => 'This PO Number has already been used.',
            'po_number.alpha_dash' => 'The PO Number may only contain letters, numbers, dashes, and underscores.',
            'items.required' => 'You must add at least one item to the purchase order.',
            'items.*.item_code.required' => 'An item is missing its code. Please re-select it.',
        ];
    }
}