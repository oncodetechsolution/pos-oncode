<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ✅ FIX: Check if the table exists to prevent "Table already exists" error on re-run.
        if (!Schema::hasTable('shop_profiles')) {
            Schema::create('shop_profiles', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->unique();
                $table->string('shop_name')->nullable();
                $table->text('shop_address')->nullable();
                $table->string('shop_phone')->nullable();
                $table->string('shop_email')->nullable();
                
                // ✅ FIX: Changed mediumblob() to the correct binary() method.
                $table->binary('shop_logo')->nullable(); 
                
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_profiles');
    }
};
