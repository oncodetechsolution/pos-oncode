<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grns', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id');
            $table->foreign('tenant_id')->references('tenant_id')->on('tenants')->onUpdate('cascade')->onDelete('cascade');

            $table->foreignId('purchase_order_id')->constrained('purchase_orders')->onDelete('cascade');
            // $table->foreignId('received_by_id')->constrained('users')->onDelete('cascade');
            // $table->foreignId('checked_by_id')->nullable()->constrained('users')->onDelete('set null');

            $table->string('received_by'); 
            $table->string('checked_by')->nullable(); 
            
            $table->string('grn_number'); 
            $table->date('received_date');
            $table->decimal('total_amount', 10, 2);
            $table->text('notes')->nullable();
            $table->timestamps();

            // Unique GRN number per tenant
            $table->unique(['tenant_id', 'grn_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grns');
    }
};