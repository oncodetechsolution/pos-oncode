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
        // users.profile_image => to MEDIUMBLOB
        DB::statement('ALTER TABLE users MODIFY profile_image MEDIUMBLOB NULL');

        // customers.image => to MEDIUMBLOB
        DB::statement('ALTER TABLE customers MODIFY image MEDIUMBLOB NULL');

        // inventories.image => to MEDIUMBLOB
        DB::statement('ALTER TABLE inventories MODIFY image MEDIUMBLOB NULL');

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
       // Revert to VARCHAR(255)
        DB::statement('ALTER TABLE users MODIFY profile_image VARCHAR(255) NULL');
        DB::statement('ALTER TABLE customers MODIFY image VARCHAR(255) NULL');
        DB::statement('ALTER TABLE inventories MODIFY image VARCHAR(255) NULL');

    }
};
