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
        if (!Schema::hasColumn('system_settings', 'tenant_id')) {
            Schema::table('system_settings', function (Blueprint $table) {
                $table->uuid('tenant_id')->nullable()->after('id')->index();
                $table->unique(['tenant_id']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('system_settings', 'tenant_id')) {
            Schema::table('system_settings', function (Blueprint $table) {
                $table->dropUnique(['tenant_id']);
                $table->dropColumn('tenant_id');
            });
        }
    }
};
