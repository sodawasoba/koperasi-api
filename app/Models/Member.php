<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Member extends Model
{
    use BelongsToBranch;

    protected $fillable = ['code', 'name', 'nik', 'phone', 'address', 'email', 'is_active'];

    protected $hidden = ['nik', 'nik_hash'];

    protected function casts(): array
    {
        return ['nik' => 'encrypted', 'is_active' => 'boolean'];
    }

    public static function hashNik(string $nik): string
    {
        return hash_hmac('sha256', $nik, config('app.key'));
    }

    protected static function booted(): void
    {
        static::saving(function (Member $m) {
            if ($m->isDirty('nik')) {
                $m->nik_hash = self::hashNik($m->nik);
            }
        });
    }
}
