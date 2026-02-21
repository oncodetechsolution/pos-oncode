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
        Schema::create('payment_records', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index(); // Essential for multi-tenancy

            $table->enum('type', ['income', 'expense']); // Differentiates between income and expense
            $table->date('payment_date');

            // This stores the name of the customer/supplier or a generic description like "Cash Sale"
            $table->string('description'); 

            // This stores the human-readable ID like 'INV001' or 'ORD002'
            // Nullable for generic cash transactions not tied to a specific document.
            $table->string('reference_id')->nullable();

            // Polymorphic relationship to link to the source model (Invoice or Order)
            // This is cleaner than just storing the ID, as it also stores the model type.
            $table->nullableMorphs('source'); // Creates `source_id` and `source_type`

            $table->decimal('subtotal', 10, 2);
            $table->decimal('paid_amount', 10, 2);
            $table->decimal('due_amount', 10, 2);

            $table->timestamps();

            // Foreign key to the tenants table (assuming you have one)
            // $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_records');
    }
};