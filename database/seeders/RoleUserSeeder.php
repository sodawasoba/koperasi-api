<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RoleUserSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['manager', 'kasir', 'kepala_gudang'] as $role) {
            $user = User::firstOrNew(['email' => "$role@koperasi.test"]);

            // Akun yang sudah ada tidak ditimpa, supaya password tidak kembali ke bawaan
            if ($user->exists) {
                continue;
            }

            $user->forceFill([
                'name' => ucwords(str_replace('_', ' ', $role)),
                'password' => Hash::make(env('SEED_PASSWORD') ?: throw new \RuntimeException('SEED_PASSWORD belum diisi')),
                'role' => $role,
                'is_active' => true,
            ])->save();
        }
    }
}
