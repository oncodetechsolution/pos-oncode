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
        // 🛠 INVENTORIES — item_code
        Schema::table('inventories', function (Blueprint $table) {
            $table->dropUnique('inventories_item_code_unique');
            $table->unique(['tenant_id', 'item_code']);
        });

        // 🛠 CUSTOMERS — customer_id and email
        Schema::table('customers', function (Blueprint $table) {
            $table->dropUnique('customers_customer_id_unique');
            $table->dropUnique('customers_email_unique');
            $table->unique(['tenant_id', 'customer_id']);
            $table->unique(['tenant_id', 'email']);
        });

        // 🛠 INVOICES — invoice_id
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropUnique('invoices_invoice_id_unique');
            $table->unique(['tenant_id', 'invoice_id']);
        });

        // 🛠 DRAFT_INVOICES — draft_invoice_id
        Schema::table('draft_invoices', function (Blueprint $table) {
            $table->dropUnique('draft_invoices_draft_invoice_id_unique');
            $table->unique(['tenant_id', 'draft_invoice_id']);
        });

        // 🛠 SUPPLIERS — email
        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropUnique('suppliers_email_unique');
            $table->unique(['tenant_id', 'email']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
       // 🔁 INVENTORIES
        Schema::table('inventories', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'item_code']);
            $table->unique('item_code');
        });

        // 🔁 CUSTOMERS
        Schema::table('customers', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'customer_id']);
            $table->dropUnique(['tenant_id', 'email']);
            $table->unique('customer_id');
            $table->unique('email');
        });

        // 🔁 INVOICES
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'invoice_id']);
            $table->unique('invoice_id');
        });

        // 🔁 DRAFT_INVOICES
        Schema::table('draft_invoices', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'draft_invoice_id']);
            $table->unique('draft_invoice_id');
        });

        // 🔁 SUPPLIERS
        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'email']);
            $table->unique('email');
        });
    }
};
