<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductAllocation extends Model
{
    protected $fillable = ['product_id', 'allocation_type_id', 'amount'];
}
