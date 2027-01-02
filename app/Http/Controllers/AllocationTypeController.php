<?php

namespace App\Http\Controllers;

use App\Models\AllocationType;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AllocationTypeController extends Controller
{
    public function index(Request $request)
    {
        return AllocationType::forBranch($request->user()->activeBranchId())->orderBy('id')
            ->get(['id', 'name', 'branch_id', 'is_active']);
    }

    public function store(Request $request)
    {
        $branch = $request->user()->activeBranchId();

        return AllocationType::create([
            'name' => $this->name($request, $branch), 'branch_id' => $branch,
            'code' => 'c-'.Str::lower(Str::random(10)), 'is_member_saving' => false,
        ]);
    }

    public function update(Request $request, AllocationType $type)
    {
        $branch = $request->user()->activeBranchId();
        // Jenis bawaan dan milik cabang lain tidak bisa diubah
        abort_unless($branch && (int) $type->branch_id === $branch, 404);
        $data = $request->validate(['is_active' => ['sometimes', 'boolean']]);
        $type->update(['name' => $this->name($request, $branch, $type->id)] + $data);

        return $type;
    }

    private function name(Request $request, ?int $branch, ?int $ignore = null): string
    {
        $name = trim($request->validate(['name' => ['required', 'string', 'max:50']])['name']);

        $used = AllocationType::forBranch($branch)->when($ignore, fn ($q) => $q->whereKeyNot($ignore))
            ->whereRaw('lower(name) = ?', [mb_strtolower($name)])->exists();
        if ($used) {
            throw ValidationException::withMessages(['name' => 'Nama pembagian itu sudah ada.']);
        }

        return $name;
    }
}
