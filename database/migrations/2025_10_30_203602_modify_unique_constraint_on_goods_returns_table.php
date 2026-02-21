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
        Schema::table('goods_returns', function (Blueprint $table) {
            // 1. Drop the old, global unique index on 'return_note_number'.
            // The default index name is usually 'table_column_unique'.
            $table->dropUnique('goods_returns_return_note_number_unique');

            // 2. Add the new composite unique index for tenant_id and return_note_number.
            $table->unique(['tenant_id', 'return_note_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('goods_returns', function (Blueprint $table) {
            // Reverse the process: drop the composite index...
            $table->dropUnique(['tenant_id', 'return_note_number']);

            // ...and re-add the old global one.
            $table->unique('return_note_number');
        });
    }
};