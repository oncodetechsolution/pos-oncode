<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB; // <-- Import the DB Facade

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // This query updates all existing rows in the bank_accounts table.
        // It sets the available_balance to be the same as the opening_balance.
        DB::table('bank_accounts')->update([
            'available_balance' => DB::raw('opening_balance')
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // If you were to roll back this migration, you might want to reset the column.
        // This step is optional but good practice.
        DB::table('bank_accounts')->update([
            'available_balance' => 0
        ]);
    }
};
