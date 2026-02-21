<?php

// database/migrations/[timestamp]_create_accounting_tables.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // Bank accounts table
        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('account_number');
            $table->string('account_type');
            $table->decimal('opening_balance', 12, 2)->default(0);
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Bank transactions table
        Schema::create('bank_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_account_id')->constrained();
            $table->date('transaction_date');
            $table->enum('type', ['credit', 'debit']);
            $table->string('reference')->nullable();
            $table->text('description');
            $table->decimal('amount', 12, 2);
            $table->decimal('balance', 12, 2);
            $table->enum('status', ['pending', 'completed', 'failed', 'reconciled']);
            $table->timestamps();
        });

        // Expenses table
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('category');
            $table->date('expense_date');
            $table->string('reference')->nullable();
            $table->text('description');
            $table->decimal('amount', 12, 2);
            $table->enum('status', ['pending', 'approved', 'paid', 'rejected']);
            $table->string('payment_method')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('bank_transactions');
        Schema::dropIfExists('bank_accounts');
    }
};