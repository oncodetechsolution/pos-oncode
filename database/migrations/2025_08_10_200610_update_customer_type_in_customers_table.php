<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Step 1: Temporarily change the column to a VARCHAR.
        // This allows us to update the values to anything we want without errors.
        DB::statement("ALTER TABLE customers MODIFY COLUMN type VARCHAR(255) NULL DEFAULT NULL");

        // Step 2: Update the existing data to the new values.
        DB::table('customers')->where('type', 'individual')->update(['type' => 'retail']);
        DB::table('customers')->where('type', 'business')->update(['type' => 'wholesale']);

        // Step 3: Now that all data is clean, change the column to the new ENUM definition.
        DB::statement("ALTER TABLE customers MODIFY COLUMN type ENUM('retail', 'wholesale') NULL DEFAULT NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
       // Step 1: Temporarily change the column to a VARCHAR to allow any value.
        DB::statement("ALTER TABLE customers MODIFY COLUMN type VARCHAR(255) NULL DEFAULT NULL");

        // Step 2: Revert the data from new values back to the old ones.
        DB::table('customers')->where('type', 'retail')->update(['type' => 'individual']);
        DB::table('customers')->where('type', 'wholesale')->update(['type' => 'business']);

        // Step 3: Change the column back to the original ENUM definition.
        DB::statement("ALTER TABLE customers MODIFY COLUMN type ENUM('individual', 'business') NULL DEFAULT NULL");
    
    }
};
