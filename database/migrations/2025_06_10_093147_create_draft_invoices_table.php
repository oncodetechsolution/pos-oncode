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
        Schema::create('draft_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('draft_invoice_id')->unique(); // e.g., INV0001
            $table->foreignId('customer_id')->constrained()->onDelete('cascade');
            $table->string('prepared_by');
            $table->string('preparer_phone');
            $table->string('preparer_email');
            $table->date('billing_date');
            $table->date('due_date');
            $table->decimal('subtotal', 10, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('draft_invoices');
    }
};
