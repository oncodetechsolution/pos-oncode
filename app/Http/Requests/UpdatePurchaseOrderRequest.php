<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;

class UpdatePurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tenantId = Auth::user()->tenant_id;
        // Get the purchase order ID from the route parameter
        $purchaseOrderId = $this->route('purchaseOrder')->id;

        return [
            'po_number' => [
                'required',
                'string',
                'alpha_dash',
                'max:255',
                // This rule checks for uniqueness, but ignores the current purchase order's ID
                Rule::unique('purchase_orders')->where('tenant_id', $tenantId)->ignore($purchaseOrderId),
            ],
            'order_date' => 'required|date',
            'expected_date' => 'nullable|date|after_or_equal:order_date',
            'supplier_id' => 'required|exists:suppliers,id',

            'items' => 'required|array|min:1',
            'items.*.item_code' => 'required|exists:inventories,id',
            'items.*.quantity' => 'required|numeric|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.tax' => 'nullable|numeric|min:0',
            'items.*.discount' => 'nullable|numeric|min:0',
        ];
    }
}