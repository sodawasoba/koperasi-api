<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use BelongsToBranch;

    protected $fillable = ['sku', 'name', 'brand', 'unit', 'avg_cost', 'sell_price', 'min_stock', 'is_active'];

    public function units()
    {
        return $this->hasMany(ProductUnit::class);
    }

    public function factorOf(?string $unit): float
    {
        if ($unit === null || $unit === $this->unit) {
            return 1;
        }
        $found = $this->units()->where('name', $unit)->first();
        abort_unless($found, 422, "Satuan $unit tidak ada pada produk $this->name.");

        return (float) $found->factor;
    }

    public function allocations()
    {
        return $this->hasMany(ProductAllocation::class);
    }
}
