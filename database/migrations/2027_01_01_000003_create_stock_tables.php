<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_allocations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->foreignId('allocation_type_id')->constrained();
            $t->decimal('amount', 15, 2);
            $t->timestamps();
            $t->unique(['product_id', 'allocation_type_id']);
        });
        Schema::create('stock_ins', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained();
            $t->foreignId('supplier_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->decimal('qty', 12, 3);
            $t->decimal('buy_price', 15, 2);
            $t->date('date');
            $t->timestamps();
        });
        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->enum('type', ['masuk', 'jual', 'opname', 'batal']);
            $t->decimal('qty', 12, 3);
            $t->decimal('stock_after', 12, 3);
            $t->nullableMorphs('reference');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stock_ins');
        Schema::dropIfExists('product_allocations');
    }
};
