<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\PaymentRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use App\Models\BankAccount; // <-- 1. IMPORT BankAccount
use App\Traits\ManagesBankAccountTransactions; // <-- 2. IMPORT THE TRAIT


class SettlementController extends Controller
{
    use ManagesBankAccountTransactions; // <-- 3. USE THE TRAIT

    /**
     * Display the customer settlement page with a list of customers.
     */
    public function showCustomerSettlement(Request $request)
    {
        // Fetch all customers except for 'Cash'
        $customers = Customer::where('name', '!=', 'Cash')->orderBy('name')->get();
        $bankAccounts = BankAccount::all(); // <-- 4. FETCH BANK ACCOUNTS
        
        $dues = collect();
        $selectedCustomerId = null;

        if ($request->filled('customer_id')) {
            $selectedCustomerId = $request->customer_id;
            $customer = Customer::find($selectedCustomerId);

            if ($customer) {
                // Fetch all payment records with a due amount for this customer
                $dues = PaymentRecord::where('type', 'income')
                    ->where('description', $customer->name)
                    ->where('due_amount', '>', 0)
                    ->orderBy('payment_date', 'asc') // Oldest dues first
                    ->get();
            }
        }

        return view('pages.customer-settlement', [
            'customers' => $customers,
            'dues' => $dues,
            'selectedCustomerId' => $selectedCustomerId,
            'bankAccounts' => $bankAccounts, // <-- 5. PASS TO VIEW
        ]);
    }

    /**
     * Display the supplier settlement page with a list of suppliers.
     */
    public function showSupplierSettlement(Request $request)
    {
        // Fetch all suppliers except for 'Cash'
        $suppliers = Supplier::where('name', '!=', 'Cash')->orderBy('name')->get();
        $bankAccounts = BankAccount::all(); // <-- 4. FETCH BANK ACCOUNTS


        $dues = collect();
        $selectedSupplierId = null;

        if ($request->filled('supplier_id')) {
            $selectedSupplierId = $request->supplier_id;
            $supplier = Supplier::find($selectedSupplierId);

            if ($supplier) {
                // Fetch all payment records with a due amount for this supplier
                $dues = PaymentRecord::where('type', 'expense')
                    ->where('description', $supplier->name)
                    ->where('due_amount', '>', 0)
                    ->orderBy('payment_date', 'asc') // Oldest dues first
                    ->get();
            }
        }
        
        return view('pages.supplier-settlement', [
            'suppliers' => $suppliers,
            'dues' => $dues,
            'selectedSupplierId' => $selectedSupplierId,
            'bankAccounts' => $bankAccounts, // <-- 5. PASS TO VIEW
        ]);
    }

    /**
     * Process a bulk payment to settle multiple dues.
     */
    
    
        public function processPayment(Request $request)
    {
        // --- TEMPORARY DEBUGGING ---
        // Log the entire request to see exactly what the form is sending.
        Log::info('--- Settlement Payment Attempt ---', $request->all());

        // --- 1. VALIDATION ---
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'party_type' => ['required', Rule::in(['customer', 'supplier'])],
            'party_id' => ['required', 'integer'],
            'cash_amount' => ['required', 'numeric', 'min:0.01'],
            'record_ids' => ['required', 'array', 'min:1'],
            'record_ids.*' => ['integer', 'exists:payment_records,id'],
            // <-- 6. ADD VALIDATION FOR NEW FIELDS -->
            'bank_account_id' => 'nullable|exists:bank_accounts,id',
            'reference_id' => 'nullable|string|max:255',
        ]);

        // --- TEMPORARY DEBUGGING ---
        // If validation fails, log the errors and redirect back with them.
        if ($validator->fails()) {
            Log::error('Settlement validation failed.', $validator->errors()->toArray());
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();
        Log::info('Validation passed.', $validated);

        DB::beginTransaction();
        try {
            // --- 2. DATA PREPARATION ---
            $recordsToSettle = PaymentRecord::whereIn('id', $validated['record_ids'])
                                            ->orderBy('payment_date', 'asc')
                                            ->lockForUpdate()
                                            ->get();

            // --- TEMPORARY DEBUGGING ---
            if ($recordsToSettle->isEmpty()) {
                Log::warning('No records found to settle for IDs:', $validated['record_ids']);
                // This case should be rare due to 'exists' validation, but it's good to check.
                DB::rollBack();
                return back()->with('error', 'Could not find the selected records to settle.');
            }
            Log::info('Found ' . $recordsToSettle->count() . ' records to settle.');

            $totalDueOfSelected = $recordsToSettle->sum('due_amount');
            // This is the single source of truth for the amount to be settled.
            $amountToSettle = min(floatval($validated['cash_amount']), $totalDueOfSelected);
            // $cashToApply = min(floatval($validated['cash_amount']), $totalDueOfSelected);
             $cashToApply = $amountToSettle;

            Log::info('Total Due: ' . $totalDueOfSelected . ' | Cash Entered: ' . $validated['cash_amount'] . ' | Cash to Apply: ' . $cashToApply);

            // --- 3. SETTLEMENT LOGIC ---
            foreach ($recordsToSettle as $record) {
                if ($cashToApply <= 0) {
                    Log::info('Cash to apply is zero or less. Breaking loop.');
                    break;
                }

                $amountToPay = min($cashToApply, $record->due_amount);
                Log::info("Processing Record ID: {$record->id}. Due: {$record->due_amount}. Paying: {$amountToPay}");

                $record->paid_amount += $amountToPay;
                $record->due_amount -= $amountToPay;
                
                if ($amountToPay > 0) {
                    $record->payment_date = now()->toDateString();
                }

                $record->save();
                Log::info("Saved Record ID: {$record->id}. New Due: {$record->due_amount}");

                $cashToApply -= $amountToPay;
            }
            // <-- 7. ADD THE CALL TO OUR NEW TRAIT METHOD -->
            $partyName = '';
            $paymentType = '';
            if ($validated['party_type'] === 'customer') {
                $party = Customer::find($validated['party_id']);
                $partyName = $party->name;
                $paymentType = 'income';
            } else {
                $party = Supplier::find($validated['party_id']);
                $partyName = $party->name;
                $paymentType = 'expense';
            }

            // This runs in parallel to your existing logic, within the same transaction.
            // $this->recordSettlementBankTransaction($paymentType, $request, $partyName);
             // <-- THE CRITICAL FIX: Pass the final calculated amount `$amountToSettle` to the trait -->
            $this->recordSettlementBankTransaction($paymentType, $amountToSettle, $request, $partyName);

            // --- 4. COMMIT & RESPOND ---
            DB::commit();
            Log::info('--- Settlement Successful ---');
            return back()->with('success', 'Payment successful! Dues have been settled.');

        } catch (\Exception $e) {
            // --- 5. ERROR HANDLING ---
            DB::rollBack();
            Log::error('--- Settlement Failed with Exception ---', [
                'error' => $e->getMessage(),
                'request' => $request->all(),
                'trace' => $e->getTraceAsString()
            ]);
            return back()->with('error', 'An error occurred during payment processing. Please try again.');
        }
    }
}