<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('app:super-admin {email}', function (string $email) {
    $password = $this->secret('Password (minimal 8 karakter)');
    if (strlen((string) $password) < 8 || App\Models\User::where('email', $email)->exists()) {
        $this->error('Password terlalu pendek atau email sudah dipakai.');

        return 1;
    }
    (new App\Models\User)->forceFill(['name' => 'Super Admin', 'email' => $email, 'password' => Illuminate\Support\Facades\Hash::make($password), 'role' => 'super_admin', 'is_active' => true])->save();
    $this->info('Super admin dibuat.');
})->purpose('Membuat akun super admin');
