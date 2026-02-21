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
        Schema::table('customers', function (Blueprint $table) {
            // Make 'address' nullable
            $table->string('address')->nullable()->change();
            
            // ✅ FIX: The enum values must be passed as an array.
            $table->enum('type', ['individual', 'business'])->nullable()->change();
            
            // ✅ FIX: The enum values must be passed as an array.
            $table->enum('status', ['active', 'inactive'])->nullable()->default('active')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            // Revert changes if you ever need to rollback
            $table->string('address')->nullable(false)->change();

            // ✅ FIX: The enum values must be passed as an array.
            $table->enum('type', ['individual', 'business'])->nullable(false)->change();

            // ✅ FIX: The enum values must be passed as an array.
            $table->enum('status', ['active', 'inactive'])->nullable(false)->default('active')->change();
        });
    }
};