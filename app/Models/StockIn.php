<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockIn extends Model
{
    use BelongsToBranch;

    protected $fillable = ['invoice_no', 'product_id', 'supplier_id', 'user_id', 'qty', 'buy_price', 'date'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }
}
