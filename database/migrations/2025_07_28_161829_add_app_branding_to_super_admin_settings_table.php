<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('super_admin_settings', function (Blueprint $table) {
            $table->string('app_name')->nullable()->after('id');
            $table->string('app_phone')->nullable()->after('app_name');
            $table->string('app_email')->nullable()->after('app_phone');
            $table->binary('app_logo')->nullable()->after('app_email'); // ✅ ADD: For the logo image
        });
    }

    public function down(): void
    {
        Schema::table('super_admin_settings', function (Blueprint $table) {
            $table->dropColumn(['app_name', 'app_phone', 'app_email', 'app_logo']);
        });
    }
};