<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Barang yang sudah diterima gudang dan menunggu harga dari manager
    public function up(): void
    {
        Schema::create('goods_receipts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained();
            $t->foreignId('supplier_id')->constrained();
            $t->foreignId('product_id')->nullable()->constrained();
            $t->foreignId('user_id')->constrained();
            $t->string('name');
            $t->string('brand', 100)->default('');
            $t->string('unit', 20);
            $t->decimal('qty', 15, 3);
            $t->date('date');
            $t->string('status', 10)->default('menunggu');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('goods_receipts');
    }
};
