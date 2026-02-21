<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('inventories', function (Blueprint $table) {
            // Drop the old price column
            $table->dropColumn('price');

            // Add the new pricing columns after the 'category' column for organization
            $table->decimal('retail_price', 10, 2)->after('category'); // This is the required one
            $table->decimal('wholesale_price', 10, 2)->nullable()->after('retail_price');
            $table->decimal('cost', 10, 2)->nullable()->after('wholesale_price');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inventories', function (Blueprint $table) {
            // Drop the new columns
            $table->dropColumn(['retail_price', 'wholesale_price', 'cost']);

            // Re-add the old price column
            $table->decimal('price', 10, 2)->nullable()->after('category');
        });
    }
};
