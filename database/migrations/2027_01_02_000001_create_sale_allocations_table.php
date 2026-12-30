<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sale_allocations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $t->foreignId('allocation_type_id')->constrained();
            $t->decimal('amount', 15, 2);
            $t->timestamps();
            $t->unique(['sale_id', 'allocation_type_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_allocations');
    }
};
