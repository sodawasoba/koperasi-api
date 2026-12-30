<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sale_items', function (Blueprint $t) {
            $t->string('unit_name', 20)->nullable();
            $t->decimal('unit_qty', 12, 3)->nullable();
            $t->decimal('unit_price', 15, 2)->nullable();
        });
        Schema::create('receipt_settings', function (Blueprint $t) {
            $t->id();
            $t->text('header')->nullable();
            $t->text('footer')->nullable();
            $t->unsignedTinyInteger('paper_width')->default(58);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receipt_settings');
        Schema::table('sale_items', fn (Blueprint $t) => $t->dropColumn(['unit_name', 'unit_qty', 'unit_price']));
    }
};
