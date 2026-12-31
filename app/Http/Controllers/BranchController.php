<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Cooperative;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BranchController extends Controller
{
    public function index()
    {
        return Branch::with('cooperative')->orderBy('cooperative_id')->orderBy('id')->get();
    }

    public function store(Request $request)
    {
        return Branch::create($this->rules($request))->load('cooperative');
    }

    public function update(Request $request, Branch $branch)
    {
        $branch->update($this->rules($request, $branch));

        // Cabang nonaktif: semua sesi penggunanya diputus
        if (! $branch->is_active) {
            User::where('branch_id', $branch->id)->get()->each(fn ($u) => $u->tokens()->delete());
        }

        return $branch;
    }

    public function renameCooperative(Request $request, Cooperative $cooperative)
    {
        $cooperative->update($request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('cooperatives')->ignore($cooperative->id)],
        ]));

        return $cooperative;
    }

    private function rules(Request $request, ?Branch $branch = null): array
    {
        $data = $request->validate([
            'cooperative' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:20', Rule::unique('branches')->ignore($branch?->id)],
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        // Nama koperasi baru otomatis dibuat
        $data['cooperative_id'] = Cooperative::firstOrCreate(['name' => trim($data['cooperative'])])->id;
        unset($data['cooperative']);

        return $data;
    }
}
