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
        Schema::table('tenant_requests', function (Blueprint $table) {
            // ✅ FIX: Added 'pending' to the list of allowed values to support existing data.
            $table->enum('payment_status', [
                'pending',
                'paid',
                'verification_pending',
                'not_required',
                'rejected'
            ])->default('not_required')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tenant_requests', function (Blueprint $table) {
            // Revert the column definition to its previous state
            $table->enum('payment_status', [
                'pending',
                'paid',
                'verification_pending'
            ])->default('pending')->change();
        });
    }
};
