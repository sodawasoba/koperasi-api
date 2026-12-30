<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    private const FIELDS = ['id', 'name', 'email', 'role', 'is_active'];

    public function index()
    {
        return User::orderBy('name')->get(self::FIELDS);
    }

    public function store(Request $request)
    {
        return $this->save($request, new User);
    }

    public function update(Request $request, User $user)
    {
        return $this->save($request, $user);
    }

    private function save(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'password' => [$user->exists ? 'nullable' : 'required', 'string', 'min:8'],
            'role' => ['required', 'in:manager,kasir,kepala_gudang'],
            'is_active' => ['required', 'boolean'],
        ]);

        // Manager tidak boleh mengunci dirinya sendiri
        if ($user->is($request->user()) && ($data['role'] !== 'manager' || ! $data['is_active'])) {
            throw ValidationException::withMessages(['role' => 'Anda tidak bisa mengubah role atau menonaktifkan akun sendiri.']);
        }

        // Password kosong saat mengubah berarti tidak diganti
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->forceFill($data)->save();

        // Sesi lama diputus jika akun dinonaktifkan atau password diganti
        if (! $user->is($request->user()) && (! $data['is_active'] || isset($data['password']))) {
            $user->tokens()->delete();
        }

        return $user->only(self::FIELDS);
    }
}
