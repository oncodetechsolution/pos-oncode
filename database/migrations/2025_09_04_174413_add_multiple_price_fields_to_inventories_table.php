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
            //
        });Schema::table('inventories', function (Blueprint $table) {
            // Add new fields for alternate prices
            $table->decimal('retail_price_2', 10, 2)->nullable()->after('retail_price');
            $table->decimal('retail_price_3', 10, 2)->nullable()->after('retail_price_2');
            
            $table->decimal('wholesale_price_2', 10, 2)->nullable()->after('wholesale_price');
            $table->decimal('wholesale_price_3', 10, 2)->nullable()->after('wholesale_price_2');

            $table->decimal('cost_2', 10, 2)->nullable()->after('cost');
            $table->decimal('cost_3', 10, 2)->nullable()->after('cost_2');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inventories', function (Blueprint $table) {
            $table->dropColumn([
                'retail_price_2', 'retail_price_3',
                'wholesale_price_2', 'wholesale_price_3',
                'cost_2', 'cost_3'
            ]);
        });
    }
};
