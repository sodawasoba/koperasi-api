<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AllocationType extends Model
{
    protected $fillable = ['code', 'name', 'is_member_saving', 'branch_id', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function scopeForBranch($query, ?int $branch)
    {
        return $query->where(fn ($q) => $q->whereNull('branch_id')->orWhere('branch_id', $branch ?? 0));
    }
}
