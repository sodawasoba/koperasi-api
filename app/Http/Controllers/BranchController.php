<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BranchController extends Controller
{
    public function index()
    {
        return Branch::orderBy('id')->get();
    }

    public function store(Request $request)
    {
        return Branch::create($this->rules($request));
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

    private function rules(Request $request, ?Branch $branch = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('branches')->ignore($branch?->id)],
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }
}
