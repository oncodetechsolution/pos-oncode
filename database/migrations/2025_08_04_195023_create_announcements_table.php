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
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('body');
            $table->enum('level', ['info', 'warning', 'critical'])->default('info');
            $table->timestamp('starts_at')->nullable(); // Optional scheduling
            $table->timestamp('ends_at')->nullable();   // Optional expiration
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Track per-tenant (and subadmin) read status
        Schema::create('announcement_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('announcement_id')->constrained()->cascadeOnDelete();
            $table->string('tenant_id')->index();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // if you want per-user granularity
            $table->timestamp('read_at')->nullable();
            $table->unique(['announcement_id', 'tenant_id', 'user_id'], 'announcement_read_unique');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
         Schema::dropIfExists('announcement_reads');
        Schema::dropIfExists('announcements');
    
    }
};
