<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReceiptSettingController extends Controller
{
    public function show()
    {
        $row = DB::table('receipt_settings')->where('branch_id', request()->user()->activeBranchId())->first();

        return [
            'header' => $row->header ?? "KOPERASI PRODUSEN\nAlamat koperasi",
            'footer' => $row->footer ?? 'Terima kasih',
            'paper_width' => (int) ($row->paper_width ?? 58),
        ];
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'header' => ['nullable', 'string', 'max:500'],
            'footer' => ['nullable', 'string', 'max:500'],
            'paper_width' => ['required', 'in:58,76,80,100,148,210'],
        ]);
        $data['header'] ??= '';
        $data['footer'] ??= '';

        $branch = $request->user()->activeBranchId();
        abort_unless($branch, 422, 'Pilih cabang dulu.');

        DB::table('receipt_settings')->updateOrInsert(['branch_id' => $branch], $data + ['updated_at' => now()]);

        return $this->show();
    }
}
