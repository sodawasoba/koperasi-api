<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReceiptSettingController extends Controller
{
    public function show()
    {
        $row = DB::table('receipt_settings')->where('id', 1)->first();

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
            'paper_width' => ['required', 'in:58,80'],
        ]);
        $data['header'] ??= '';
        $data['footer'] ??= '';

        DB::table('receipt_settings')->updateOrInsert(['id' => 1], $data + ['updated_at' => now()]);

        return $this->show();
    }
}
