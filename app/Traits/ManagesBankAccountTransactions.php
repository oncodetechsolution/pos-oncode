<?php

namespace App\Traits; // Corrected namespace

use App\Models\BankAccount;
use Illuminate\Http\Request;
use Exception;
use App\Models\BankTransaction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

trait ManagesBankAccountTransactions
{
    
    
    /**
     * Updates bank balance and creates a bank transaction record using the existing schema.
     * This is designed to be called within a DB::transaction block.
     *
     * @param string  $type 'income' (credit) or 'expense' (debit).
     * @param Request $request The incoming request.
     * @param string  $partyName The name of the Customer or Supplier.
     * @param Model   $sourceModel The Invoice or Order model that triggered this.
     */
    protected function updateBankAccountBalance(string $type, Request $request, string $partyName, Model $sourceModel)
    {
        $cashPaid = floatval($request->input('summary_cash', 0));
        $subtotal = floatval($request->input('summary_subtotal', 0));
        $isCashParty = (strtolower($partyName) === 'cash');

        $amountToUpdate = $cashPaid;
        // Apply the special rule for "Cash" customers/suppliers
        if ($isCashParty && $cashPaid <= 0) {
            $amountToUpdate = $subtotal;
        }

        // <-- BUG FIX #1: Cap the transaction amount at the subtotal -->
        // Prevents overpayment from affecting bank balance incorrectly.
        // The actual amount moved to/from the bank cannot exceed the bill's subtotal.
        $amountToUpdate = min($amountToUpdate, $subtotal);


        // If no money is being moved, exit the function.
        if ($amountToUpdate <= 0) {
            return;
        }

        $tenantId = auth()->user()->tenant_id;
        $bankAccountId = $request->input('bank_account_id');

        // Determine which account to use (selected bank or default "Cash")
        if ($bankAccountId) {
            $account = BankAccount::findOrFail($bankAccountId);
        } else {
            $account = BankAccount::firstOrCreate(
                ['name' => 'Cash', 'tenant_id' => $tenantId],
                [
                    'account_number' => 'CASH-' . $tenantId,
                    'account_type' => 'Cash Account',
                    'opening_balance' => 0,
                    'available_balance' => 0,
                ]
            );
        }

        // --- ACTION: This is the ONLY place the balance is changed ---
        if ($type === 'income') {
            $account->increment('available_balance', $amountToUpdate);
        } elseif ($type === 'expense') {
            if ($account->available_balance < $amountToUpdate) {
                throw new Exception("Insufficient funds in '{$account->name}' account. Available: {$account->available_balance}, Required: {$amountToUpdate}");
            }
            $account->decrement('available_balance', $amountToUpdate);
        }

        // --- LOGGING: Create the transaction record without affecting balance again ---
        BankTransaction::create([
            'bank_account_id'  => $account->id,
            'transaction_date' => now()->toDateString(),
            'type'             => ($type === 'income') ? 'debit' : 'credit',
            'amount'           => $amountToUpdate,
            'balance'          => $account->available_balance, // A snapshot of the balance *after* the change
            'description'      => "Payment for " . ($sourceModel->invoice_id ?? $sourceModel->order_id) . " from/to " . $partyName,
            'reference'        => $request->input('reference_id'),
            'status'           => 'completed',
            // tenant_id is handled by HasTenantScope on the BankTransaction model
        ]);
    }
    
    /**
     * ✅ NEW METHOD - For transactions where amounts are calculated on the server (e.g., GRN Invoices).
     * This method takes amounts as direct arguments, bypassing the Request object for financial values.
     */
    // protected function updateBankAccountBalanceFromServer(string $type, string $partyName, Model $sourceModel, float $subtotal, float $cashPaid, ?int $bankAccountId, ?string $referenceId)
    // {
    //     Log::channel('daily')->info('--- [TRAIT] Starting Bank Balance Update (from Server) ---');
    //     Log::channel('daily')->info("[TRAIT] Data from Server: [Subtotal: {$subtotal}, Cash Paid: {$cashPaid}]");

    //     // Use the new, dedicated method to perform the actual update.
    //     $this->performBankUpdate(
    //         $type,
    //         $partyName,
    //         $sourceModel,
    //         $subtotal,
    //         $cashPaid,
    //         $bankAccountId,
    //         $referenceId
    //     );
    // }

    // /**
    //  * ✅ NEW PRIVATE HELPER - Centralizes the core bank update logic and logging.
    //  * This is called by both public methods.
    //  */
    // private function performBankUpdate(string $type, string $partyName, Model $sourceModel, float $subtotal, float $cashPaid, ?int $bankAccountId, ?string $referenceId)
    // {
    //     $isCashParty = (strtolower($partyName) === 'cash');
    //     $amountToUpdate = $cashPaid;

    //     if ($isCashParty && $cashPaid <= 0) {
    //         $amountToUpdate = $subtotal;
    //         Log::channel('daily')->info("[TRAIT-CORE] Cash party with no cash paid. Setting amount to update to subtotal: {$amountToUpdate}");
    //     }

    //     $amountToUpdate = min($amountToUpdate, $subtotal);
    //     Log::channel('daily')->info("[TRAIT-CORE] Capped amount at subtotal. Final amount to update: {$amountToUpdate}");

    //     if ($amountToUpdate <= 0) {
    //         Log::channel('daily')->info('[TRAIT-CORE] Amount to update is zero or less. Skipping bank transaction.');
    //         return;
    //     }

    //     $tenantId = auth()->user()->tenant_id;
    //     $account = null;

    //     if ($bankAccountId) {
    //         $account = BankAccount::find($bankAccountId);
    //         Log::channel('daily')->info("[TRAIT-CORE] Attempting to use selected bank account ID: {$bankAccountId}. Found: " . ($account ? 'Yes' : 'No'));
    //     } else {
    //         $account = BankAccount::firstOrCreate(
    //             ['name' => 'Cash', 'tenant_id' => $tenantId],
    //             ['account_number' => 'CASH-' . $tenantId, 'account_type' => 'Cash Account', 'opening_balance' => 0, 'available_balance' => 0]
    //         );
    //         Log::channel('daily')->info("[TRAIT-CORE] No bank account selected. Using default 'Cash' account. ID: {$account->id}");
    //     }

    //     if (!$account) {
    //         Log::channel('daily')->error("[TRAIT-CORE] Could not find or create a bank account. Aborting transaction.");
    //         throw new Exception("Could not find or create a bank account for the transaction.");
    //     }

    //     Log::channel('daily')->info("[TRAIT-CORE] Account '{$account->name}' (ID: {$account->id}) balance before update: {$account->available_balance}");

    //     if ($type === 'expense') {
    //         if ($account->available_balance < $amountToUpdate) {
    //             Log::channel('daily')->error("[TRAIT-CORE] Insufficient funds. Available: {$account->available_balance}, Required: {$amountToUpdate}");
    //             throw new Exception("Insufficient funds in '{$account->name}' account. Available: {$account->available_balance}, Required: {$amountToUpdate}");
    //         }
    //         $account->decrement('available_balance', $amountToUpdate);
    //         Log::channel('daily')->info("[TRAIT-CORE] Type is 'expense'. Decrementing balance by {$amountToUpdate}.");
    //     } else { // 'income'
    //         $account->increment('available_balance', $amountToUpdate);
    //         Log::channel('daily')->info("[TRAIT-CORE] Type is 'income'. Incrementing balance by {$amountToUpdate}.");
    //     }
        
    //     $account->refresh();
    //     Log::channel('daily')->info("[TRAIT-CORE] Account balance after update: {$account->available_balance}");

    //     BankTransaction::create([
    //         'bank_account_id'  => $account->id,
    //         'transaction_date' => now()->toDateString(),
    //         'type'             => ($type === 'income') ? 'debit' : 'credit',
    //         'amount'           => $amountToUpdate,
    //         'balance'          => $account->available_balance,
    //         'description'      => "Payment for " . ($sourceModel->invoice_id ?? $sourceModel->order_id) . " from/to " . $partyName,
    //         'reference'        => $referenceId,
    //         'status'           => 'completed',
    //     ]);

    //     Log::channel('daily')->info("[TRAIT-CORE] BankTransaction record created successfully.");
    // }

    protected function recordSettlementBankTransaction(string $type, float $amountToSettle, Request $request, string $partyName)
    {
        // The controller now provides the final amount. We only check if it's > 0.
        if ($amountToSettle <= 0) {
            return;
        }

        $tenantId = auth()->user()->tenant_id;
        $bankAccountId = $request->input('bank_account_id');

        if ($bankAccountId) {
            $account = BankAccount::findOrFail($bankAccountId);
        } else {
            $account = BankAccount::firstOrCreate(
                ['name' => 'Cash', 'tenant_id' => $tenantId],
                ['account_number' => 'CASH-' . $tenantId, 'account_type' => 'Cash Account', 'opening_balance' => 0]
            );
        }

        if ($type === 'income') {
            $account->increment('available_balance', $amountToSettle);
        } elseif ($type === 'expense') {
            if ($account->available_balance < $amountToSettle) {
                throw new Exception("Insufficient funds in '{$account->name}' account to complete settlement.");
            }
            $account->decrement('available_balance', $amountToSettle);
        }

        BankTransaction::create([
            'bank_account_id'  => $account->id,
            'transaction_date' => now()->toDateString(),
            'type'             => ($type === 'income') ? 'debit' : 'credit',
            'amount'           => $amountToSettle,
            'balance'          => $account->available_balance,
            'description'      => "Settlement payment from/to " . $partyName,
            'reference'        => $request->input('reference_id'),
            'status'           => 'completed',
        ]);
    }
}