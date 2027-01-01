<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Cooperative;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

    // Koperasi baru langsung punya cabang "Pusat" supaya bisa diberi manager
    public function storeCooperative(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('cooperatives')],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        return DB::transaction(function () use ($data) {
            $cooperative = Cooperative::create(['name' => trim($data['name'])]);
            Branch::create([
                'cooperative_id' => $cooperative->id, 'code' => "K{$cooperative->id}-PUSAT",
                'name' => 'Pusat', 'address' => $data['address'] ?? null,
            ]);

            return $cooperative;
        });
    }

    public function cooperatives()
    {
        return Cooperative::orderBy('name')->get();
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
            'cooperative_id' => ['required', 'exists:cooperatives,id'],
            'code' => ['required', 'string', 'max:20', Rule::unique('branches')->ignore($branch?->id)],
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        return $data;
    }
}
