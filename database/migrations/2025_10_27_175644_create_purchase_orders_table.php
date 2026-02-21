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
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->foreignId('supplier_id')->constrained('suppliers')->onDelete('cascade');
            
            // ✅ CORRECTION: Removed the problematic collation.
            // The column will now inherit the table's default collation ('utf8mb4_unicode_ci'),
            // which is also case-insensitive and compatible with your database.
            $table->string('po_number'); 
            
            $table->date('order_date');
            $table->date('expected_date')->nullable();
            $table->decimal('total_amount', 10, 2)->default(0.00);
            $table->string('status')->default('Pending'); // e.g., Pending, Completed, Partially Received
            $table->text('notes')->nullable();
            $table->timestamps();

            // ✅ Unique constraint scoped to the tenant
            $table->unique(['tenant_id', 'po_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_orders');
    }
};