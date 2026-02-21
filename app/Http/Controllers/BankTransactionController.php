<?php
// app/Http/Controllers/BankTransactionController.php
namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\BankTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB; // <-- Import DB Facade for transactions
use Throwable;

class BankTransactionController extends Controller
{
    
    public function store(Request $request)
    {
        $validated = $request->validate([
            'bank_account_id' => 'required|exists:bank_accounts,id',
            'transaction_date' => 'required|date',
            'type' => 'required|in:credit,debit',
            'description' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'status' => 'required|in:pending,completed,failed,reconciled',
            'reference' => 'nullable|string|max:255', // <-- Add validation for reference
        ]);

        try {
            $transaction = DB::transaction(function () use ($validated) {
                // Find the account. The HasTenantScope trait will ensure it belongs to the tenant.
                $account = BankAccount::findOrFail($validated['bank_account_id']);
                $amount = $validated['amount'];

                // Correctly update the account's available balance
                if ($validated['type'] === 'debit') { // Debit = Money IN
                    $account->increment('available_balance', $amount);
                } else { // Credit = Money OUT
                    $account->decrement('available_balance', $amount);
                }

                // The 'balance' on the transaction is a snapshot of the account's balance AFTER this transaction.
                $validated['balance'] = $account->available_balance;

                // Create the transaction record
                return BankTransaction::create($validated);
            });

            return response()->json([
                'success' => true,
                'transaction' => $transaction,
                'message' => 'Transaction added and balance updated successfully'
            ]);

        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create transaction: ' . $e->getMessage()
            ], 500);
        }
    }

    
    /**
 * ✅ REVISED: Update the specified transaction in storage and recalculate balance.
 * We now eager-load the bankAccount relationship for better performance.
 */
public function update(Request $request, BankTransaction $transaction)
{
    // Eager load the relationship to ensure it's available and prevent extra queries
    $transaction->load('bankAccount'); 

    $validated = $request->validate([
        'transaction_date' => 'required|date',
        'type' => 'required|in:credit,debit',
        'description' => 'required|string|max:255',
        'amount' => 'required|numeric|min:0.01',
        'status' => 'required|in:pending,completed,failed,reconciled',
        'reference' => 'nullable|string|max:255',
    ]);

    try {
        DB::transaction(function () use ($transaction, $validated) {
            // 1. Find the associated bank account. This will now work correctly.
            $account = $transaction->bankAccount;

            // ... The rest of your update logic remains exactly the same ...
            // ... It will no longer fail on this line ...
            
            // 2. Revert the original transaction's effect...
            $oldAmount = $transaction->amount;
            $oldType = $transaction->type;

            if ($oldType === 'debit') {
                $account->decrement('available_balance', abs($oldAmount));
            } else {
                $account->increment('available_balance', abs($oldAmount));
            }

            // 3. Apply the new transaction's effect...
            $newAmount = $validated['amount'];
            $newType = $validated['type'];

            if ($newType === 'debit') {
                $account->increment('available_balance', $newAmount);
            } else {
                $account->decrement('available_balance', $newAmount);
            }

            // 4. Update the transaction record itself...
            $validated['balance'] = $account->available_balance;
            $validated['amount'] = $newAmount;
            $transaction->update($validated);
        });

        return response()->json([
            'success' => true,
            'message' => 'Transaction updated and balance recalculated successfully.'
        ]);

    } catch (Throwable $e) {
        return response()->json([
            'success' => false,
            'message' => 'Failed to update transaction: ' . $e->getMessage()
        ], 500);
    }
}
}