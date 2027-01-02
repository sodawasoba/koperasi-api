<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoodsReceipt extends Model
{
    use BelongsToBranch;

    protected $fillable = ['supplier_id', 'product_id', 'user_id', 'name', 'brand', 'unit', 'qty', 'date', 'status', 'invoice_no'];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }
}
