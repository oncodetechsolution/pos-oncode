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
        // Remove column from the 'invoices' table
        Schema::table('invoices', function (Blueprint $table) {
            if (Schema::hasColumn('invoices', 'payment_method')) {
                $table->dropColumn('payment_method');
            }
        });

        // Remove column from the 'draft_invoices' table
        Schema::table('draft_invoices', function (Blueprint $table) {
            if (Schema::hasColumn('draft_invoices', 'payment_method')) {
                $table->dropColumn('payment_method');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // This allows you to reverse the migration if needed
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('payment_method')->default('cod')->after('subtotal');
        });
        
        Schema::table('draft_invoices', function (Blueprint $table) {
            $table->string('payment_method')->default('cod')->after('subtotal');
        });
    }
};
