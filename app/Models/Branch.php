<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    protected $fillable = ['cooperative_id', 'code', 'name', 'address', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function cooperative()
    {
        return $this->belongsTo(Cooperative::class);
    }
}
