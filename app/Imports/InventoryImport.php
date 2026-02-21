<?php

namespace App\Imports;

use App\Models\Inventory;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Illuminate\Support\Facades\Log; // Import Log facade for debugging

class InventoryImport implements ToCollection, WithHeadingRow
{
    protected string $tenantId;
    protected array $columnMapping;

    public function __construct(string $tenantId, array $columnMapping)
    {
        $this->tenantId = $tenantId;
        $this->columnMapping = array_flip($columnMapping);
    }

    

    public function collection(Collection $rows)
    {
        foreach ($rows as $row) {
            $itemData = [];
            foreach ($this->columnMapping as $fileHeader => $systemField) {
                $fileHeaderKey = str_replace(' ', '_', strtolower(trim($fileHeader)));
                if (isset($row[$fileHeaderKey])) {
                    $itemData[$systemField] = trim($row[$fileHeaderKey]);
                }
            }

            if (empty($itemData['item_code']) || empty($itemData['name']) || !isset($itemData['retail_price'])) {
                Log::warning('Skipping import row due to missing required mapped fields.', ['data' => $itemData]);
                continue;
            }

            $validator = Validator::make($itemData, [
                'item_code' => 'required|string|max:255',
                'name' => 'required|string|max:255',
                'retail_price' => 'required|numeric|min:0',
                'wholesale_price' => 'nullable|numeric|min:0',
                'cost' => 'nullable|numeric|min:0',
                'category' => 'nullable|string|max:255',
                'tax' => 'nullable|numeric|min:0',
                'description' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                Log::warning('Skipping import row due to validation failure.', ['errors' => $validator->errors(), 'data' => $itemData]);
                continue;
            }

            $validatedData = $validator->validated();

            // ✅ THE FINAL, GUARANTEED FIX:
            // Use the same explicit logic as your working InventoryController@store method.
            
            // Find an existing inventory item or create a new instance.
            $inventory = Inventory::firstOrNew([
                'tenant_id' => $this->tenantId,
                'item_code' => $validatedData['item_code'],
            ]);

            // Now, manually set all the properties from the validated data.
            $inventory->name = $validatedData['name'];
            $inventory->retail_price = $validatedData['retail_price'];
            
            // Business logic for wholesale price
            $inventory->wholesale_price = $validatedData['wholesale_price'] ?? $validatedData['retail_price'];
            
            $inventory->cost = $validatedData['cost'] ?? null;
            $inventory->category = $validatedData['category'] ?? null;
            $inventory->tax = $validatedData['tax'] ?? 0.00;
            $inventory->description = $validatedData['description'] ?? null;
            
            // If it's a new item, set the default stock quantity.
            if (!$inventory->exists) {
                $inventory->stock_quantity = 0;
            }

            // Save the model to the database (either creates or updates).
            $inventory->save();
        }
    }
}