<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

// Semua query model ini otomatis dibatasi ke cabang pengguna yang login
trait BelongsToBranch
{
    protected static function bootBelongsToBranch(): void
    {
        static::addGlobalScope('branch', function (Builder $query) {
            if ($user = Auth::user()) {
                $query->where($query->getModel()->getTable().'.branch_id', $user->activeBranchId() ?? 0);
            }
        });

        static::creating(function ($model) {
            if ($user = Auth::user()) {
                abort_unless($user->activeBranchId(), 422, 'Pilih cabang dulu.');
                $model->branch_id = $user->activeBranchId();
            } else {
                $model->branch_id ??= Branch::min('id'); // perintah artisan dan seeder
            }
        });
    }
}
