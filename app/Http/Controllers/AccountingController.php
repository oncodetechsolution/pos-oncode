<?php
// app/Http/Controllers/AccountingController.php
namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\Expenses;
use App\Models\ExpenseCategory;
// Assuming you have a way to get these, like from settings
// use App\Services\CurrencyService; 

class AccountingController extends Controller
{
    
    public function bankSummary()
    {
        // The HasTenantScope trait handles filtering these automatically
        // $bankAccounts = BankAccount::all();
        // $transactions = BankTransaction::latest()->get(); // Example query
        // Paginate bank accounts, 6 per page
        $bankAccounts = BankAccount::orderBy('name', 'asc')->paginate(6, ['*'], 'accountsPage');

        // Paginate transactions, 10 per page
        $transactions = BankTransaction::latest()->paginate(10, ['*'], 'transactionsPage');

        return view('pages.bank-summary', [
            'bankAccounts' => $bankAccounts,
            'transactions' => $transactions,
            // 'currencySymbol' => $currencyService->getSymbol(),
            // 'currencyRate' => $currencyService->getRate(),
        ]);
    }

    /**
     * Display the expense summary page.
     */
    public function expenseSummary()
    {
        // The HasTenantScope trait handles filtering these automatically
        // $expenses = Expenses::latest()->get();
        // We also give each paginator a unique page name to prevent conflicts.
        $expenses = Expenses::latest()->paginate(10, ['*'], 'expensesPage');

        $expenseCategories = ExpenseCategory::orderBy('name', 'asc')->paginate(7, ['*'], 'categoriesPage');        // The expense form needs the list of bank accounts for the payment dropdown
        $bankAccounts = BankAccount::all(); 

        return view('pages.expense-summary', [
            'expenses' => $expenses,
            'expenseCategories' => $expenseCategories,
            'bankAccounts' => $bankAccounts,
            // 'currencySymbol' => $currencyService->getSymbol(),
            // 'currencyRate' => $currencyService->getRate(),
        ]);
    }
}