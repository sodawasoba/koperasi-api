<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    use BelongsToBranch;

    protected $fillable = ['invoice_no', 'member_id', 'user_id', 'total', 'total_cost', 'paid', 'due_date'];

    public function allocations()
    {
        return $this->hasMany(SaleAllocation::class);
    }
}
