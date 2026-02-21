<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_request_id')->constrained('tenant_requests')->onDelete('cascade');
            $table->string('transaction_id')->unique()->comment('ID from payment gateway or generated for bank transfer');
            $table->decimal('amount', 15, 2);
            $table->string('currency', 3);
            $table->enum('method', ['card', 'bank_transfer']);
            $table->enum('status', ['pending', 'completed', 'failed', 'refunded']);
            $table->text('gateway_response')->nullable();
            $table->string('payment_slip_path')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};