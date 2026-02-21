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
       // Add to invoices table
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('payment_method')->default('cod')->after('subtotal');
        });

        // Add to draft_invoices table
        Schema::table('draft_invoices', function (Blueprint $table) {
            $table->string('payment_method')->default('cod')->after('subtotal');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove from invoices table
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn('payment_method');
        });

        // Remove from draft_invoices table
        Schema::table('draft_invoices', function (Blueprint $table) {
            $table->dropColumn('payment_method');
        });
    }
};
