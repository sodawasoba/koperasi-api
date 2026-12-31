<?php

namespace App\Http\Controllers;

use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class MemberController extends Controller
{
    public function index()
    {
        return Member::select('*')->withDebt()->orderBy('name')->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nik' => ['required', 'digits:16'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:1000'],
            'email' => ['nullable', 'email'],
        ]);

        if (Member::where('nik_hash', Member::hashNik($data['nik']))->exists()) {
            throw ValidationException::withMessages(['nik' => 'NIK sudah terdaftar.']);
        }

        return Member::create($data + ['code' => sprintf('AGT-%04d', Member::max('id') + 1)]);
    }
}
