<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['users', 'products', 'suppliers', 'members', 'sales', 'stock_ins', 'receipt_settings'];

    public function up(): void
    {
        Schema::create('branches', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->string('name');
            $t->string('address', 500)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        $pusat = DB::table('branches')->insertGetId(['code' => 'PUSAT', 'name' => 'Pusat', 'created_at' => now(), 'updated_at' => now()]);

        // Data lama dipindahkan ke cabang Pusat
        foreach (self::TABLES as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->foreignId('branch_id')->nullable()->constrained());
            DB::table($table)->update(['branch_id' => $pusat]);
        }

        Schema::table('users', fn (Blueprint $t) => $t->string('role', 20)->default('kasir')->change());

        // Kode anggota dan NIK cukup unik di dalam satu cabang
        Schema::table('members', function (Blueprint $t) {
            $t->dropUnique(['code']);
            $t->dropUnique(['nik_hash']);
            $t->unique(['branch_id', 'code']);
            $t->unique(['branch_id', 'nik_hash']);
        });
    }
};
