<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['stock_ins', 'goods_receipts'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->string('invoice_no', 50)->nullable());
        }
    }

    public function down(): void
    {
        foreach (['stock_ins', 'goods_receipts'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn('invoice_no'));
        }
    }
};
