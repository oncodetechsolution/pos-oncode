<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Inventory;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Models\Supplier;
use Illuminate\Support\Facades\Auth; // ✅ ADD: Import Auth facade
use Illuminate\Validation\Rule;       // ✅ ADD: Import Rule class for validation

class InventoryController extends Controller
{
    // Show all inventory
    public function index()
    {
        // $inventories = Inventory::all();
        $inventories = Inventory::orderBy('name', 'asc')->paginate(15);


         // ✅ THE FIX: Get all unique, non-empty categories for the current tenant.
        $categories = Inventory::query()
            ->whereNotNull('category') // Ignore items with no category
            ->where('category', '!=', '') // Ignore items with an empty string category
            ->distinct() // Get only unique values
            ->orderBy('category', 'asc') // Sort them alphabetically
            ->pluck('category'); // Get just the category names

        // return view('pages.inventory', compact('inventories'));
         // Pass both variables to the view
        return view('pages.inventory', compact('inventories', 'categories'));
    }

    // Show create form
    
    public function create()
    {
        $suppliers = Supplier::where('status', 'active')->orderBy('name')->get();
        return view('pages.inventory-form', compact('suppliers'));
    }


    // Store new inventory

    public function store(Request $request)
    {
        $validated = $request->validate([
            'item_code' => [
                'required', 'string', 'max:255',
                Rule::unique('inventories')->where(fn ($query) => $query->where('tenant_id', auth()->user()->tenant_id)),
            ],
            'name' => 'required|string|max:255',
            'retail_price' => 'required|numeric|min:0',
            'retail_price_2' => 'nullable|numeric|min:0',      // ADDED
            'retail_price_3' => 'nullable|numeric|min:0', 
            'wholesale_price' => 'nullable|numeric|min:0',
            'wholesale_price_2' => 'nullable|numeric|min:0',   // ADDED
            'wholesale_price_3' => 'nullable|numeric|min:0',
            'cost' => 'nullable|numeric|min:0',
            'cost_2' => 'nullable|numeric|min:0',              // ADDED
            'cost_3' => 'nullable|numeric|min:0',  
            'category' => 'nullable|string|max:255',
            'tax' => 'nullable|numeric|min:0',
            'image' => 'nullable|image',
            'description' => 'nullable|string',
            'supplier_id' => 'nullable|exists:suppliers,id',
        ]);

        // ✅ THE FOOLPROOF METHOD: Instantiate and set properties manually.
        $inventory = new Inventory();
        
        $inventory->item_code = $validated['item_code'];
        $inventory->name = $validated['name'];
        $inventory->retail_price = $validated['retail_price'];
        
        // Logic for wholesale price
        $inventory->wholesale_price = $validated['wholesale_price'] ?? $validated['retail_price'];
        
        $inventory->cost = $validated['cost'] ?? null;

        // ADDED: Assign new prices, defaulting to null if not provided
        $inventory->retail_price_2 = $validated['retail_price_2'] ?? null;
        $inventory->retail_price_3 = $validated['retail_price_3'] ?? null;
        $inventory->wholesale_price_2 = $validated['wholesale_price_2'] ?? null;
        $inventory->wholesale_price_3 = $validated['wholesale_price_3'] ?? null;
        $inventory->cost_2 = $validated['cost_2'] ?? null;
        $inventory->cost_3 = $validated['cost_3'] ?? null;

        $inventory->category = $validated['category'] ?? null;
        $inventory->tax = $validated['tax'] ?? 0.00;
        $inventory->description = $validated['description'] ?? null;
        $inventory->supplier_id = $validated['supplier_id'] ?? null;
        
        // Handle image
        if ($request->hasFile('image')) {
            $inventory->image = file_get_contents($request->file('image')->getRealPath());
        }
        
        // Set defaults
        $inventory->stock_quantity = 0;
        
        // The HasTenantScope trait should handle this, but setting it explicitly is safer.
        $inventory->tenant_id = auth()->user()->tenant_id;

        // Save the new model
        $inventory->save();

        return redirect()->route('inventories.index')->with('success', 'Inventory added successfully.');
    }

    // Show single inventory
    public function show($id)
    {
        $inventory = Inventory::findOrFail($id);
        return view('pages.inventory-view', compact('inventory'));
    }

    // Show edit form
    

    public function edit($id)
    {
        $inventory = Inventory::findOrFail($id);
        $suppliers = Supplier::where('status', 'active')->orderBy('name')->get();
        return view('pages.inventory-form', compact('inventory', 'suppliers'));
    }

    // Update inventory
   public function update(Request $request, $id)
    {
        $inventory = Inventory::findOrFail($id);

        $validated = $request->validate([
            'item_code' => [
                'required', 'string', 'max:255',
                Rule::unique('inventories')->ignore($inventory->id)->where(fn ($query) => $query->where('tenant_id', auth()->user()->tenant_id)),
            ],
            'name' => 'required|string|max:255',
            'retail_price' => 'required|numeric|min:0',
            'retail_price_2' => 'nullable|numeric|min:0',      // ADDED
            'retail_price_3' => 'nullable|numeric|min:0', 
            'wholesale_price' => 'nullable|numeric|min:0',
            'wholesale_price_2' => 'nullable|numeric|min:0',   // ADDED
            'wholesale_price_3' => 'nullable|numeric|min:0',
            'cost' => 'nullable|numeric|min:0',
            'cost_2' => 'nullable|numeric|min:0',              // ADDED
            'cost_3' => 'nullable|numeric|min:0',
            'category' => 'nullable|string|max:255',
            'tax' => 'nullable|numeric|min:0',
            'image' => 'nullable|image',
            'description' => 'nullable|string',
            'supplier_id' => 'nullable|exists:suppliers,id',
        ]);

        // ✅ THE FOOLPROOF METHOD: Assign properties manually before saving.
        $inventory->item_code = $validated['item_code'];
        $inventory->name = $validated['name'];
        $inventory->retail_price = $validated['retail_price'];
        
        // Logic for wholesale price
        $inventory->wholesale_price = $validated['wholesale_price'] ?? $validated['retail_price'];
        
        $inventory->cost = $validated['cost'] ?? null;

        // ADDED: Assign new prices, defaulting to null if not provided
        $inventory->retail_price_2 = $validated['retail_price_2'] ?? null;
        $inventory->retail_price_3 = $validated['retail_price_3'] ?? null;
        $inventory->wholesale_price_2 = $validated['wholesale_price_2'] ?? null;
        $inventory->wholesale_price_3 = $validated['wholesale_price_3'] ?? null;
        $inventory->cost_2 = $validated['cost_2'] ?? null;
        $inventory->cost_3 = $validated['cost_3'] ?? null;

        $inventory->category = $validated['category'] ?? null;
        $inventory->tax = $validated['tax'] ?? 0.00;
        $inventory->description = $validated['description'] ?? null;
        $inventory->supplier_id = $validated['supplier_id'] ?? null;

        if ($request->hasFile('image')) {
            $inventory->image = file_get_contents($request->file('image')->getRealPath());
        }
        
        $inventory->save();

        return redirect()->route('inventories.index')->with('success', 'Inventory updated successfully.');
    }
    
    // Batch delete inventories
    public function destroy(Request $request)
    {
        $request->validate(['ids' => 'required|array']);

        foreach ($request->ids as $id) {
            $inventory = Inventory::find($id);
            if ($inventory) {
                // if ($inventory->image) {
                //     Storage::disk('public')->delete($inventory->image);
                // }
                $inventory->delete();
            }
        }

        // return response()->json(['status' => 'success', 'message' => 'Selected items deleted']);
        return redirect()->route('inventories.index')->with('success', 'Selected items deleted');

    }

    public function updateStatus(Request $request)
    {
        $inventory = Inventory::findOrFail($request->id);
        $inventory->status = $request->status;
        $inventory->save();

        return response()->json(['success' => true]);
    }

    

    public function search(Request $request)
    {
        $query = $request->input('q');
        $context = $request->input('context', 'retail');

        $results = Inventory::where(function ($q) use ($query) {
                $q->where('item_code', 'LIKE', "%{$query}%")
                  ->orWhere('name', 'LIKE', "%{$query}%");
            })
            ->get()
            ->map(function ($item) use ($context) {
                $unitPrice = match ($context) {
                    'purchase' => $item->cost ?? 0.00,
                    'wholesale' => $item->wholesale_price,
                    default => $item->retail_price,
                };

                return [
                    'id' => $item->id,
                    'item_code' => $item->item_code,
                    'name' => $item->name,
                    'unit_price' => $unitPrice, // Context-aware price
                    'tax' => $item->tax,
                    'stock_quantity' => $item->stock_quantity,
                    
                    // All available prices
                    'retail_price' => $item->retail_price,
                    'wholesale_price' => $item->wholesale_price,
                    'cost' => $item->cost,

                    // ADDED: Return new prices in the API response
                    'retail_price_2' => $item->retail_price_2,
                    'retail_price_3' => $item->retail_price_3,
                    'wholesale_price_2' => $item->wholesale_price_2,
                    'wholesale_price_3' => $item->wholesale_price_3,
                    'cost_2' => $item->cost_2,
                    'cost_3' => $item->cost_3,
                ];
            });

        return response()->json($results);
    }

}
