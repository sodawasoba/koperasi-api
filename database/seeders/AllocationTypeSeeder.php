<?php

namespace Database\Seeders;

use App\Models\AllocationType;
use Illuminate\Database\Seeder;

class AllocationTypeSeeder extends Seeder
{
    public function run(): void
    {
        AllocationType::updateOrCreate(['code' => 'tabungan'], ['name' => 'Tabungan anggota', 'is_member_saving' => true]);
        AllocationType::updateOrCreate(['code' => 'operasional'], ['name' => 'Biaya operasional', 'is_member_saving' => false]);
        AllocationType::updateOrCreate(['code' => 'transportasi'], ['name' => 'Transportasi', 'is_member_saving' => false]);
    }
}
