<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $t) {
            $t->id();
            $t->string('invoice_no')->unique();
            $t->foreignId('member_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->decimal('total', 15, 2);
            $t->decimal('total_cost', 15, 2);
            $t->decimal('paid', 15, 2);
            $t->enum('status', ['selesai', 'batal'])->default('selesai');
            $t->timestamps();
        });
        Schema::create('sale_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained();
            $t->decimal('qty', 12, 3);
            $t->decimal('sell_price', 15, 2);
            $t->decimal('cost_price', 15, 2);
            $t->decimal('margin', 15, 2); // per satuan
            $t->decimal('subtotal', 15, 2);
            $t->timestamps();
        });
        Schema::create('sale_item_allocations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sale_item_id')->constrained()->cascadeOnDelete();
            $t->foreignId('allocation_type_id')->constrained();
            $t->decimal('amount_per_unit', 15, 2);
            $t->decimal('total', 15, 2);
            $t->timestamps();
        });
        Schema::create('member_savings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('member_id')->constrained();
            $t->foreignId('sale_id')->nullable()->constrained();
            $t->enum('type', ['setor', 'tarik', 'koreksi']);
            $t->decimal('amount', 15, 2);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_savings');
        Schema::dropIfExists('sale_item_allocations');
        Schema::dropIfExists('sale_items');
        Schema::dropIfExists('sales');
    }
};
