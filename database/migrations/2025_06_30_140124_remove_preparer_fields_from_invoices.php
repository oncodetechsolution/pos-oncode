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
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['preparer_email', 'preparer_phone']);
        });

        Schema::table('draft_invoices', function (Blueprint $table) {
            $table->dropColumn(['preparer_email', 'preparer_phone']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
       Schema::table('invoices', function (Blueprint $table) {
            $table->string('preparer_email')->nullable();
            $table->string('preparer_phone')->nullable();
        });

        Schema::table('draft_invoices', function (Blueprint $table) {
            $table->string('preparer_email')->nullable();
            $table->string('preparer_phone')->nullable();
        });
    }
};
