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
            // Allow 'tax' to be null and set a default value of 0.00
            $table->decimal('tax', 5, 2)->nullable()->default(0.00)->change();
            
            // Allow 'stock_quantity' to be null and set a default value of 0
            $table->integer('stock_quantity')->nullable()->default(0)->change();
        
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inventories', function (Blueprint $table) {
             // This allows you to undo the changes if needed
            $table->decimal('tax', 5, 2)->nullable(false)->change();
            $table->integer('stock_quantity')->nullable(false)->change();

        });
    }
};
