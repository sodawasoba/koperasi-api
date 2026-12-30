<?php

namespace App\Console\Commands;

use App\Models\Member;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportMembers extends Command
{
    protected $signature = 'members:import {file : Path file CSV}';

    protected $description = 'Import anggota dari CSV (nama,nik,telepon,alamat,email)';

    public function handle(): int
    {
        $path = $this->argument('file');
        if (! is_readable($path) || ! ($fh = fopen($path, 'r'))) {
            $this->error('File tidak bisa dibaca.');
            return self::FAILURE;
        }

        // Excel Indonesia biasanya memakai titik koma
        $first = (string) fgets($fh);
        $sep = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        $first = preg_replace('/^\xEF\xBB\xBF/', '', $first);
        $header = array_map(fn ($h) => strtolower(trim($h)), str_getcsv(trim($first), $sep, '"', ''));

        $missing = array_diff(['nama', 'nik', 'telepon', 'alamat', 'email'], $header);
        if ($missing) {
            $this->error('Kolom kurang: '.implode(', ', $missing));
            return self::FAILURE;
        }

        $ok = 0;
        $errors = [];
        $line = 1;

        DB::transaction(function () use ($fh, $sep, $header, &$ok, &$errors, &$line) {
            $next = (int) Member::max('id');

            while (($row = fgetcsv($fh, null, $sep, '"', '')) !== false) {
                $line++;
                if ($row === [null]) {
                    continue;
                }
                if (count($row) !== count($header)) {
                    $errors[] = "Baris $line: jumlah kolom tidak sesuai";
                    continue;
                }
                $d = array_map('trim', array_combine($header, $row));
                $nik = ltrim($d['nik'], "'");

                if ($d['nama'] === '') {
                    $errors[] = "Baris $line: nama kosong";
                } elseif (! preg_match('/^\d{16}$/', $nik)) {
                    $errors[] = "Baris $line: NIK harus 16 digit";
                } elseif (Member::where('nik_hash', Member::hashNik($nik))->exists()) {
                    $errors[] = "Baris $line: NIK sudah terdaftar";
                } else {
                    Member::create([
                        'code' => sprintf('AGT-%04d', ++$next),
                        'name' => $d['nama'],
                        'nik' => $nik,
                        'phone' => $d['telepon'] ?: null,
                        'address' => $d['alamat'] ?: null,
                        'email' => $d['email'] ?: null,
                    ]);
                    $ok++;
                }
            }
        });

        fclose($fh);
        $this->info("Berhasil: $ok, dilewati: ".count($errors));
        foreach ($errors as $e) {
            $this->warn($e);
        }

        return self::SUCCESS;
    }
}
