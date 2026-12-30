<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AllocationType extends Model
{
    protected $fillable = ['code', 'name', 'is_member_saving'];
}
