<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Member extends Model
{
    use BelongsToBranch;

    // Menambahkan kolom "debt": total kekurangan bayar anggota
    public function scopeWithDebt($query)
    {
        return $query->addSelect(['debt' => Sale::selectRaw('coalesce(sum(total - paid), 0)')
            ->whereColumn('member_id', 'members.id')->whereColumn('paid', '<', 'total')]);
    }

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
