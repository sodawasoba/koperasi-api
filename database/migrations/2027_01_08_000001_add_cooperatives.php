<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cooperatives', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->timestamps();
        });
        Schema::table('branches', fn (Blueprint $t) => $t->foreignId('cooperative_id')->nullable()->constrained());

        // Cabang yang sudah ada dimasukkan ke satu koperasi awal (namanya bisa diubah)
        $id = DB::table('cooperatives')->insertGetId(['name' => 'Ruang Koperasi', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('branches')->update(['cooperative_id' => $id]);
    }
};
