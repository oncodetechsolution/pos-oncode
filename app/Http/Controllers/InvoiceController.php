<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\DraftInvoice;
use App\Models\DraftInvoiceItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Customer;
use App\Traits\RecordsPayments; // ✅ NEW: Import the trait
use App\Models\BankAccount; // <-- 1. IMPORT THE MODEL
use App\Traits\ManagesBankAccountTransactions;
use App\Models\ShopProfile;
use App\Models\PaymentRecord;
use App\Models\BankTransaction;
use Illuminate\Support\Facades\Auth;
use App\Models\Inventory;

class InvoiceController extends Controller
{
    /**
     * Display the invoice generation form with default values.
     */

     use RecordsPayments; // ✅ NEW: Use the trait

     use ManagesBankAccountTransactions;

    public function generate()
    {
        // Find the default "Cash" customer for the current tenant.
        // We use firstOrCreate to create it if it doesn't exist yet, ensuring it's always available.
        $defaultCustomer = Customer::firstOrCreate(
            ['name' => 'Cash', 'tenant_id' => auth()->user()->tenant_id],
            [
                'customer_id' => 'CUS' . str_pad(Customer::max('id') + 1, 4, '0', STR_PAD_LEFT),
                'phone' => 'xxxxxxxxxx',
                'email' => 'cash@default.com',
                'address' => 'N/A',
                'type' => 'retail',
                'status' => 'active',
            ]
        );

        // 2. FETCH THE BANK ACCOUNTS
        $bankAccounts = BankAccount::all(); // HasTenantScope handles the filtering


        // Pass the default customer to the view
        // return view('pages.billing', compact('defaultCustomer'));
        // 3. PASS THE VARIABLE TO THE VIEW
        return view('pages.billing', [
            'defaultCustomer' => $defaultCustomer,
            'bankAccounts' => $bankAccounts, // <-- ADD THIS
            // ... other variables you are passing
        ]);
    }

    public function store(Request $request)
    {
        Log::info('InvoiceController@store hit', $request->all());

        // If no customer is provided (e.g., if the user clears the "Cash" default),
        // re-assign the "Cash" customer before validation.
        if (empty($request->customer_id)) {
            $customer = Customer::firstOrCreate(
                ['name' => 'Cash', 'tenant_id' => auth()->user()->tenant_id]
            );
            $request->merge(['customer_id' => $customer->id]);
        }

        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'prepared_by' => 'required|string',
            'billing_date' => 'required|date',
            'due_date' => 'nullable|date', // Due date is now always nullable
            'items' => 'required|array|min:1',
            'items.*.item_code' => 'required|exists:inventories,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.tax' => 'required|numeric|min:0',
            'items.*.discount' => 'required|numeric|min:0',
            'items.*.total' => 'required|numeric|min:0',
            'summary_discount' => 'nullable|numeric|min:0',
            'action' => 'required|in:draft,generate',
            'bank_account_id' => 'nullable|exists:bank_accounts,id',
            'reference_id' => 'nullable|string|max:255',
        ]);

        DB::beginTransaction();

        try {
            $cashDiscount = floatval($validated['summary_discount'] ?? 0);
            $calculatedSubtotal = collect($validated['items'])->sum('total');

            if ($request->input('action') === 'draft') {
                $lastDraft = \App\Models\DraftInvoice::lockForUpdate()->orderBy('id', 'desc')->first();
                $nextDraftId = $lastDraft ? ((int) substr($lastDraft->draft_invoice_id, 3)) + 1 : 1;
                $newDraftId = 'DIN' . str_pad($nextDraftId, 4, '0', STR_PAD_LEFT);

                $draft = DraftInvoice::create([
                    'draft_invoice_id' => $newDraftId,
                    'customer_id' => $validated['customer_id'],
                    'prepared_by' => $validated['prepared_by'],
                    'billing_date' => $validated['billing_date'],
                    'due_date' => $validated['due_date'],
                    'cash_discount' => $cashDiscount,
                    'subtotal' => $calculatedSubtotal - $cashDiscount,
                ]);

                foreach ($validated['items'] as $item) {
                    DraftInvoiceItem::create([
                        'draft_invoice_id' => $draft->id,
                        'item_code' => $item['item_code'],
                        'quantity' => $item['quantity'],
                        'unit_price' => $item['unit_price'],
                        'tax' => $item['tax'],
                        'discount' => $item['discount'],
                        'total' => $item['total'],
                    ]);
                }

                DB::commit();
                return redirect()->route('invoices.generate')->with('success', 'Draft invoice saved successfully!');

            } else { // 'generate' action
                $lastInvoice = Invoice::lockForUpdate()->orderBy('id', 'desc')->first();
                $nextId = $lastInvoice ? ((int) substr($lastInvoice->invoice_id, 3)) + 1 : 1;
                $newInvoiceId = 'INV' . str_pad($nextId, 4, '0', STR_PAD_LEFT);

                $invoice = Invoice::create([
                    'invoice_id' => $newInvoiceId,
                    'customer_id' => $validated['customer_id'],
                    'prepared_by' => $validated['prepared_by'],
                    'billing_date' => $validated['billing_date'],
                    'due_date' => $validated['due_date'],
                    'subtotal' => $calculatedSubtotal - $cashDiscount,
                    'cash_discount' => $cashDiscount,
                ]);

                foreach ($validated['items'] as $item) {
                    InvoiceItem::create([
                        'invoice_id' => $invoice->id,
                        'item_code' => $item['item_code'],
                        'quantity' => $item['quantity'],
                        'unit_price' => $item['unit_price'],
                        'tax' => $item['tax'],
                        'discount' => $item['discount'],
                        'total' => $item['total'],
                    ]);

                    $inventory = \App\Models\Inventory::where('id', $item['item_code'])
                                ->where('tenant_id', auth()->user()->tenant_id)
                                ->lockForUpdate()
                                ->first();

                    if ($inventory) {
                        // ✅ MODIFICATION: The stock check is removed.
                        // We no longer throw an exception for insufficient stock.
                        // We simply decrement the quantity, which might result in a negative value.
                        // This negative value represents the "backorder" or "to be fulfilled" quantity.
                        
                        

                        // ✅ KEPT THIS LOGIC (using decrement for atomicity)
                         $inventory->decrement('stock_quantity', $item['quantity']);

                    } else {
                        throw new \Exception("Inventory item not found or does not belong to this tenant.");
                    }
                }
                // ✅ NEW: Record the income payment after the invoice is successfully created
                $customer = Customer::find($validated['customer_id']);
                $this->recordPayment('income', $request, $invoice, $customer->name);
                // <-- UPDATED: Pass the customer name to the new method -->
                // $this->updateBankAccountBalance('income', $request, $customer->name);
                // Workflow 2: Updates bank balance and creates bank_transaction record
                $this->updateBankAccountBalance('income', $request, $customer->name, $invoice);

                DB::commit();
                // return redirect()->route('invoices.show', $invoice->id)->with('success', 'Invoice created successfully!');
                // ✅ NEW REDIRECT: Add the 'print=true' parameter
                return redirect()->route('invoices.show', ['id' => $invoice->id, 'print' => 'true'])->with('success', 'Invoice created successfully!');
            }
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Invoice store failed', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return back()->with('error', 'Something went wrong: ' . $e->getMessage());
        }
    }

    // ✅ START: NEW METHOD TO SHOW THE EDIT FORM FOR A FINALIZED INVOICE
    public function edit(Invoice $invoice)
    {
        // Eager load relationships to avoid N+1 queries in the view
        $invoice->load('customer', 'items.inventory');
        $bankAccounts = BankAccount::all();

        // We pass the $invoice object to the view, but name the variable 'draft'.
        // This is a clever trick to reuse the exact same billing form,
        // which is already designed to populate data from a '$draft' object.
        return view('pages.billing', [
            'draft' => $invoice,
            'bankAccounts' => $bankAccounts
        ]);
    }
    // ✅ END: NEW EDIT METHOD

    // ✅ START: NEW METHOD TO UPDATE A FINALIZED INVOICE
    public function updateInvoice(Request $request, Invoice $invoice)
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'prepared_by' => 'required|string',
            'billing_date' => 'required|date',
            'due_date' => 'nullable|date',
            'items' => 'required|array|min:1',
            'items.*.item_code' => 'required|exists:inventories,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.tax' => 'required|numeric|min:0',
            'items.*.discount' => 'required|numeric|min:0',
            'items.*.total' => 'required|numeric|min:0',
            'summary_discount' => 'nullable|numeric|min:0',
            'bank_account_id' => 'nullable|exists:bank_accounts,id',
            'reference_id' => 'nullable|string|max:255',
        ]);

        DB::beginTransaction();
        try {
            // STEP 1: Reverse the original invoice's impact
            $this->reverseInvoiceTransactions($invoice);

            // STEP 2: Update the invoice with new data and re-apply impacts
            $cashDiscount = floatval($validated['summary_discount'] ?? 0);
            $calculatedSubtotal = collect($validated['items'])->sum('total');

            // Update the main invoice record
            $invoice->update([
                'customer_id' => $validated['customer_id'],
                'prepared_by' => $validated['prepared_by'],
                'billing_date' => $validated['billing_date'],
                'due_date' => $validated['due_date'],
                'subtotal' => $calculatedSubtotal - $cashDiscount,
                'cash_discount' => $cashDiscount,
            ]);

            // Delete old items and create new ones
            $invoice->items()->delete();
            foreach ($validated['items'] as $item) {
                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'item_code' => $item['item_code'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'tax' => $item['tax'],
                    'discount' => $item['discount'],
                    'total' => $item['total'],
                ]);

                // Decrement stock for the new/updated items
                $inventory = Inventory::where('id', $item['item_code'])->lockForUpdate()->first();
                if ($inventory) {
                    $inventory->decrement('stock_quantity', $item['quantity']);
                }
            }

            // Record the new payment and update bank balance using your existing traits
            $customer = Customer::find($validated['customer_id']);
            $this->recordPayment('income', $request, $invoice, $customer->name);
            $this->updateBankAccountBalance('income', $request, $customer->name, $invoice);

            DB::commit();
            return redirect()->route('invoices.billingHistory')->with('success', 'Invoice ' . $invoice->invoice_id . ' updated successfully!');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Invoice update failed', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return back()->with('error', 'Failed to update invoice: ' . $e->getMessage());
        }
    }
    // ✅ END: NEW UPDATE METHOD


    // Your other methods (index, show, delete, etc.) remain the same.
    // The `update` method is also simplified below.
    public function update(Request $request, $id)
    {
        Log::info('InvoiceController@update hit', ['id' => $id, 'data' => $request->all()]);

        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'prepared_by' => 'required|string',
            'billing_date' => 'required|date',
            'due_date' => 'nullable|date|after_or_equal:billing_date',
            'items' => 'required|array|min:1',
            'items.*.item_code' => 'required|string',
            'items.*.quantity' => 'required|numeric|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.tax' => 'nullable|numeric|min:0',
            'items.*.discount' => 'nullable|numeric|min:0',
            'items.*.total' => 'required|numeric|min:0',
            'action' => 'required|in:draft,generate',
            'summary_discount' => 'nullable|numeric|min:0',
            'bank_account_id' => 'nullable|exists:bank_accounts,id',
            'reference_id' => 'nullable|string|max:255',

        ]);

        DB::beginTransaction();
        try {
            $draft = DraftInvoice::with('items')->findOrFail($id);
            $cashDiscount = floatval($validated['summary_discount'] ?? 0);
            $subtotal = collect($validated['items'])->sum('total');

            if ($validated['action'] === 'draft') {
                $draft->update([
                    'customer_id' => $validated['customer_id'],
                    'prepared_by' => $validated['prepared_by'],
                    'billing_date' => $validated['billing_date'],
                    'due_date' => $validated['due_date'],
                    'cash_discount' => $cashDiscount,
                    'subtotal' => $subtotal - $cashDiscount,
                ]);

                DraftInvoiceItem::where('draft_invoice_id', $draft->id)->delete();
                foreach ($validated['items'] as $item) {
                    DraftInvoiceItem::create([
                        'draft_invoice_id' => $draft->id,
                        'item_code' => $item['item_code'],
                        'quantity' => $item['quantity'],
                        'unit_price' => $item['unit_price'],
                        'tax' => $item['tax'] ?? 0,
                        'discount' => $item['discount'] ?? 0,
                        'total' => $item['total'],
                    ]);
                }
                DB::commit();
                return redirect()->back()->with('success', 'Draft invoice updated successfully.');

            } else { // 'generate' action
                $lastInvoice = Invoice::lockForUpdate()->orderBy('id', 'desc')->first();
                $nextId = $lastInvoice ? ((int) substr($lastInvoice->invoice_id, 3)) + 1 : 1;
                $newInvoiceId = 'INV' . str_pad($nextId, 4, '0', STR_PAD_LEFT);

                $invoice = Invoice::create([
                    'invoice_id' => $newInvoiceId,
                    'customer_id' => $validated['customer_id'],
                    'prepared_by' => $validated['prepared_by'],
                    'billing_date' => $validated['billing_date'],
                    'due_date' => $validated['due_date'],
                    'subtotal' => $subtotal - $cashDiscount,
                    'cash_discount' => $cashDiscount,
                ]);

                foreach ($validated['items'] as $itemData) {
                    InvoiceItem::create([
                        'invoice_id' => $invoice->id,
                        'item_code' => $itemData['item_code'],
                        'quantity' => $itemData['quantity'],
                        'unit_price' => $itemData['unit_price'],
                        'tax' => $itemData['tax'] ?? 0,
                        'discount' => $itemData['discount'] ?? 0,
                        'total' => $itemData['total'],
                    ]);

                    $inventory = \App\Models\Inventory::where('id', $itemData['item_code'])
                        ->where('tenant_id', auth()->user()->tenant_id)
                        ->lockForUpdate()->first();
                    if ($inventory) {
                        // ✅ MODIFICATION: The stock check is removed here as well.
                        // The logic is now consistent with the store() method.
                        // We just decrement the stock, allowing it to go negative if necessary.
                        $inventory->decrement('stock_quantity', $itemData['quantity']);
                    }
                }
                // ✅ NEW: Record the income payment after the invoice is successfully created
                $customer = Customer::find($validated['customer_id']);
                $this->recordPayment('income', $request, $invoice, $customer->name);
                // $this->updateBankAccountBalance('income', $request, $customer->name);
                // Workflow 2: Updates bank balance and creates bank_transaction record
                $this->updateBankAccountBalance('income', $request, $customer->name, $invoice);

                $draft->items()->delete();
                $draft->delete();
                DB::commit();
                // return redirect()->route('invoices.show', $invoice->id)->with('success', 'Invoice generated successfully!');
                // ✅ NEW REDIRECT: Add the 'print=true' parameter
                return redirect()->route('invoices.show', ['id' => $invoice->id, 'print' => 'true'])->with('success', 'Invoice created successfully!');
            }
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Invoice update failed', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return redirect()->back()->with('error', 'Failed to update the invoice: ' . $e->getMessage());
        }
    }
    
    // ... your other existing methods like billingHistory, show, deleteInvoices, editDraft ...

    // View all finalized (printed) invoices
    public function index()
    {
        $invoices = Invoice::with('customer')->orderByDesc('id')->get();

        return view('pages.billing-history', compact('invoices'));
    }

    
    public function draftindex()
    {
        $draftInvoices = DraftInvoice::with('customer')->orderByDesc('id')->get();

        return view('pages.billing-history', compact('draftInvoices'));
    }



    public function billingHistory(Request $request)
    {
        // Get all filter inputs from the request
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $searchTerm = $request->input('search');

        // Start base queries, automatically scoped by tenant
        $invoiceQuery = Invoice::with('customer');
        $draftQuery = DraftInvoice::with('customer');

        // ✅ FIX #1: Apply date filter using whereDate for robustness
        if ($startDate && $endDate) {
            $invoiceQuery->whereDate('billing_date', '>=', $startDate)->whereDate('billing_date', '<=', $endDate);
            $draftQuery->whereDate('billing_date', '>=', $startDate)->whereDate('billing_date', '<=', $endDate);
        }

        // ✅ FIX #2: Apply search term filter to both queries
        if ($searchTerm) {
            $invoiceQuery->where(function ($query) use ($searchTerm) {
                $query->where('invoice_id', 'like', "%{$searchTerm}%")
                      ->orWhereHas('customer', function ($q) use ($searchTerm) {
                          $q->where('name', 'like', "%{$searchTerm}%");
                      });
            });
            $draftQuery->where(function ($query) use ($searchTerm) {
                $query->where('draft_invoice_id', 'like', "%{$searchTerm}%")
                      ->orWhereHas('customer', function ($q) use ($searchTerm) {
                          $q->where('name', 'like', "%{$searchTerm}%");
                      });
            });
        }

        // $invoices = $invoiceQuery->orderByDesc('id')->get();
        // $draftInvoices = $draftQuery->orderByDesc('id')->get();

        // We use unique page names ('invoices_page', 'drafts_page') to ensure
        // the pagination for each tab works independently.

        $invoices = $invoiceQuery->orderByDesc('id')->paginate(15, ['*'], 'invoices_page');
        $draftInvoices = $draftQuery->orderByDesc('id')->paginate(15, ['*'], 'drafts_page');

        return view('pages.billing-history', compact('invoices', 'draftInvoices'));
    }


    // 2. View Single Invoice Details
    public function show($id)
    {
        $invoice = Invoice::with([
            'customer',
            'items.inventory'
        ])->findOrFail($id);

        // ✅ ADD: Fetch the current tenant's shop profile.
        // The HasTenantScope trait on the ShopProfile model automatically handles
        // fetching the correct profile for the currently logged-in user's tenant.
        $shopProfile = ShopProfile::first(); 

        return view('pages.billing-preview', compact('invoice','shopProfile'));
    }

    public function draftshow($id)
    {
        $invoice = DraftInvoice::with([
            'customer',
            'items.inventory'
        ])->findOrFail($id);

        return view('pages.billing-preview', compact('invoice'));
    }


    public function editDraft($id)
    {
        $draft = DraftInvoice::with('items')->findOrFail($id);
        // FETCH THE BANK ACCOUNTS FOR THE EDIT VIEW AS WELL
        $bankAccounts = BankAccount::all();
        return view('pages.billing', compact('draft', 'bankAccounts'));
    }

    // ✅ START: REUSABLE HELPER METHOD FOR REVERSING TRANSACTIONS
    /**
     * Reverses the financial and inventory effects of a given invoice.
     * This is used for both editing and deleting an invoice.
     *
     * @param Invoice $invoice
     * @return void
     */
    private function reverseInvoiceTransactions(Invoice $invoice)
    {
        // Step A: Reverse the associated Bank Transaction and update Bank Balance
        $descriptionPattern = "Payment for " . $invoice->invoice_id . "%";
        $bankTx = BankTransaction::where('description', 'like', $descriptionPattern)->first();

        if ($bankTx) {
            $account = BankAccount::find($bankTx->bank_account_id);
            if ($account) {
                if ($bankTx->type === 'debit') { // 'debit' is income
                    $account->decrement('available_balance', $bankTx->amount);
                }
            }
            $bankTx->delete();
        }

        // Step B: Reverse the associated Payment Record
        if (strtolower($invoice->customer->name) === 'cash') {
            $cashRecord = PaymentRecord::where('description', 'Cash Sale')->where('type', 'income')->first();
            if ($cashRecord) {
                $paidAmount = $bankTx ? $bankTx->amount : 0;
                $cashRecord->decrement('subtotal', $invoice->subtotal);
                $cashRecord->decrement('paid_amount', $paidAmount);
            }
        } else {
            PaymentRecord::where('source_type', Invoice::class)->where('source_id', $invoice->id)->delete();
        }

        // Step C: Restore Inventory Stock
        foreach ($invoice->items as $item) {
            Inventory::where('id', $item->item_code)->lockForUpdate()->increment('stock_quantity', $item->quantity);
        }
    }
    // ✅ END: REUSABLE HELPER METHOD

    public function deleteInvoices(Request $request)
    {
        $validated = $request->validate([
            'draft_ids' => 'nullable|array',
            'draft_ids.*' => 'exists:draft_invoices,id',
            'invoice_ids' => 'nullable|array',
            'invoice_ids.*' => 'exists:invoices,id',
        ]);

        DB::beginTransaction();
        try {
            if (!empty($validated['draft_ids'])) {
                DraftInvoiceItem::whereIn('draft_invoice_id', $validated['draft_ids'])->delete();
                DraftInvoice::whereIn('id', $validated['draft_ids'])->delete();
            }

            if (!empty($validated['invoice_ids'])) {
                $invoicesToDelete = Invoice::with('customer', 'items')->whereIn('id', $validated['invoice_ids'])->get();

                foreach ($invoicesToDelete as $invoice) {
                    // ✅ MODIFIED: Use the new helper method
                    $this->reverseInvoiceTransactions($invoice);
                }

                InvoiceItem::whereIn('invoice_id', $validated['invoice_ids'])->delete();
                Invoice::whereIn('id', $validated['invoice_ids'])->delete();
            }

            DB::commit();
            return redirect()->back()->with('success', 'Selected records deleted and all associated data has been reversed successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to delete invoices', ['error' => $e->getMessage()]);
            return redirect()->back()->with('error', 'Failed to delete selected invoices. All changes have been reverted.');
        }
    }


}