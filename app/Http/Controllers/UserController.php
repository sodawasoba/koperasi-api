<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    private const FIELDS = ['id', 'name', 'email', 'role', 'is_active', 'branch_id'];

    public function index()
    {
        $actor = request()->user();

        // Super admin hanya mengurus akun manager
        return User::when(
            $actor->role === 'super_admin',
            fn ($q) => $q->where('role', 'manager'),
            fn ($q) => $q->where('branch_id', $actor->branch_id ?? 0),
        )->orderBy('name')->get(self::FIELDS);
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
        $actor = $request->user();
        $isSuper = $actor->role === 'super_admin';
        $branch = $actor->branch_id;
        if ($isSuper) {
            abort_if($user->exists && $user->role !== 'manager', 404);
            $branch = (int) $request->validate(['branch_id' => ['required', 'exists:branches,id']])['branch_id'];
        } else {
            abort_unless($branch, 403, 'Akses ditolak.');
            abort_if($user->exists && $user->branch_id !== $branch, 404);
        }
        // Akun manager hanya diatur super admin (manager boleh mengubah datanya sendiri)
        abort_if(! $isSuper && $user->exists && $user->role === 'manager' && ! $user->is($actor), 403, 'Akses ditolak.');
        $roles = $isSuper ? 'manager' : ($user->is($actor) ? 'manager' : 'kasir,kepala_gudang');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'password' => [$user->exists ? 'nullable' : 'required', 'string', 'min:8'],
            'role' => ['required', "in:$roles"],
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

        $moved = $user->exists && $user->branch_id !== $branch;
        $user->forceFill($data + ['branch_id' => $branch])->save();

        // Sesi lama diputus jika akun dinonaktifkan atau password diganti
        if (! $user->is($request->user()) && (! $data['is_active'] || isset($data['password']) || $moved)) {
            $user->tokens()->delete();
        }

        return $user->only(self::FIELDS);
    }
}
