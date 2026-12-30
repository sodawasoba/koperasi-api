<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaleAllocation extends Model
{
    protected $fillable = ['sale_id', 'allocation_type_id', 'amount'];
}
