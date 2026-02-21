<?php
// app/Http/Controllers/ExpenseController.php
namespace App\Http\Controllers;


use App\Models\Expenses;
use Illuminate\Http\Request;
use App\Models\ExpenseCategory;
use App\Models\BankAccount;
use Illuminate\Support\Facades\DB; // <-- Import DB for transactions
use Illuminate\Support\Facades\Auth; // <-- Import Auth


class ExpenseController extends Controller
{
    

    public function create()
    {
        // The HasTenantScope trait will automatically filter these to the current tenant
        $bankAccounts = BankAccount::all();
        $expenseCategories = ExpenseCategory::all();

        // Assuming your view is at 'tenant.expenses.create'
        return view('tenant.expenses.create', [
            'bankAccounts' => $bankAccounts,
            'expenseCategories' => $expenseCategories,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category' => 'required|string',
            'expense_date' => 'required|date',
            'description' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'status' => 'required|in:pending,approved,paid,rejected',
            'payment_method' => 'required|string',
            'reference_id' => 'nullable|string|max:255',
        ]);

        try {
            $expense = DB::transaction(function () use ($validated) {
                $paymentMethodName = $validated['payment_method'];
                $expenseAmount = $validated['amount'];
                $tenantId = Auth::user()->tenant_id;

                if ($paymentMethodName === 'Cash') {
                    $account = BankAccount::firstOrCreate(
                        ['name' => 'Cash', 'tenant_id' => $tenantId],
                        ['account_number' => 'CASH-' . $tenantId, 'account_type' => 'Cash Account', 'opening_balance' => 0, 'available_balance' => 0]
                    );
                } else {
                    // The HasTenantScope trait ensures we only find accounts for the current tenant.
                    $account = BankAccount::where('name', $paymentMethodName)->firstOrFail();
                }

                // <-- NEW: Insufficient funds check
                if ($account->available_balance < $expenseAmount) {
                    throw new \Exception("Insufficient funds in the '{$account->name}' account.");
                }

                // Decrement the balance
                $account->decrement('available_balance', $expenseAmount);

                // Create the Expense record
                return Expenses::create($validated);
            });

            return response()->json([
                'success' => true,
                'expense' => $expense,
                'message' => 'Expense added and balance updated successfully'
            ]);

        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create expense: ' . $e->getMessage()
            ], 422); // Use 422 for validation/logic errors
        }
    }

    /**
     *  <-- COMPLETELY REBUILT UPDATE METHOD -->
     *  This method now handles reverting the old transaction and applying the new one.
     */
    public function update(Request $request, Expenses $expense)
    {
        $validated = $request->validate([
            'category' => 'required|string',
            'expense_date' => 'required|date',
            'description' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'status' => 'required|in:pending,approved,paid,rejected',
            'payment_method' => 'required|string',
            'reference_id' => 'nullable|string|max:255',
        ]);

        try {
            DB::transaction(function () use ($expense, $validated) {
                // Details of the original transaction
                $originalAmount = $expense->amount;
                $originalPaymentMethod = $expense->payment_method;
                $tenantId = Auth::user()->tenant_id;

                // --- 1. Revert the original transaction ---
                if ($originalPaymentMethod === 'Cash') {
                    $originalAccount = BankAccount::firstOrCreate(['name' => 'Cash', 'tenant_id' => $tenantId]);
                } else {
                    $originalAccount = BankAccount::where('name', $originalPaymentMethod)->first();
                }

                if ($originalAccount) {
                    $originalAccount->increment('available_balance', $originalAmount);
                }

                // --- 2. Apply the new transaction ---
                $newPaymentMethodName = $validated['payment_method'];
                $newExpenseAmount = $validated['amount'];

                if ($newPaymentMethodName === 'Cash') {
                    $newAccount = BankAccount::firstOrCreate(['name' => 'Cash', 'tenant_id' => $tenantId]);
                } else {
                    $newAccount = BankAccount::where('name', $newPaymentMethodName)->firstOrFail();
                }

                // <-- NEW: Insufficient funds check for the new transaction
                if ($newAccount->available_balance < $newExpenseAmount) {
                    throw new \Exception("Insufficient funds in the new '{$newAccount->name}' account to complete the update.");
                }

                $newAccount->decrement('available_balance', $newExpenseAmount);

                // --- 3. Update the expense record itself ---
                $expense->update($validated);
            });

            return response()->json([
                'success' => true,
                'message' => 'Expense updated successfully'
            ]);

        } catch (Throwable $e) {
            // The transaction will be automatically rolled back on exception.
            return response()->json([
                'success' => false,
                'message' => 'Failed to update expense: ' . $e->getMessage()
            ], 422);
        }
    }


public function storeCategory(Request $request)
{
    try {
        $request->validate([
            'name' => 'required|string|max:100',
        ]);

        $category = ExpenseCategory::create([
            'name' => $request->name,
            // Optional: 'tenant_id' => auth()->user()->tenant_id,
            // But if HasTenantScope handles it, you can omit it
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'category' => $category]);
        }

        return back()->with('success', 'Category added successfully');

    } catch (\Throwable $e) {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }

        return back()->withErrors(['message' => 'Something went wrong.']);
    }
}


public function deleteCategory($id)
{
    $category = ExpenseCategory::findOrFail($id);
    $category->delete();

    return back()->with('success', 'Category deleted successfully');
}


}