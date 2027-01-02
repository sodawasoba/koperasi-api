<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Tiga jenis bawaan berlaku untuk semua (branch_id kosong); tambahan manager hanya untuk cabangnya
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('allocation_types', function (Blueprint $t) {
            $t->foreignId('branch_id')->nullable()->constrained();
            $t->boolean('is_active')->default(true);
        });
    }
};
