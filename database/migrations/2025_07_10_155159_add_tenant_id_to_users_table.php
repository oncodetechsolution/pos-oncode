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
        $tables = [
            'users',
            'bank_accounts',
            'bank_transactions',
            'customers',
            'draft_invoice_items',
            'draft_invoices',
            'expenses',
            'inventories',
            'invoice_items',
            'invoices',
            'suppliers',
            'system_settings',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table) && !Schema::hasColumn($table, 'tenant_id')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->string('tenant_id')->nullable()->index()->after('id');
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tables = [
            'users',
            'bank_accounts',
            'bank_transactions',
            'customers',
            'draft_invoice_items',
            'draft_invoices',
            'expenses',
            'inventories',
            'invoice_items',
            'invoices',
            'suppliers',
            'system_settings',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'tenant_id')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->dropColumn('tenant_id');
                });
            }
        }
    }
};
