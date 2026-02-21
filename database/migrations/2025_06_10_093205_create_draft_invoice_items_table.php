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
        Schema::create('draft_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('draft_invoice_id')->constrained()->onDelete('cascade');
            
            $table->foreignId('item_code')->constrained('inventories')->onDelete('cascade');
            $table->integer('quantity');
            $table->decimal('unit_price', 10, 2);
            $table->decimal('tax', 5, 2);
            $table->decimal('discount', 5, 2);
            $table->decimal('total', 10, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('draft_invoice_items');
    }
};
