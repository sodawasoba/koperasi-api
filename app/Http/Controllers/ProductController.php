<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function index()
    {
        return ['products' => Product::with('units')->addSelect([
            'last_buy_price' => \App\Models\StockIn::select('buy_price')->whereColumn('product_id', 'products.id')->latest('id')->limit(1),
        ])->orderBy('name')->get()];
    }

    public function store(Request $request)
    {
        return $this->save($request, new Product);
    }

    public function update(Request $request, Product $product)
    {
        return $this->save($request, $product);
    }

    private function save(Request $request, Product $product)
    {
        $money = ['required', 'numeric', 'min:0', 'max:999999999999'];

        $data = $request->validate([
            'sku' => ['required', 'string', 'max:50', Rule::unique('products')->ignore($product->id)],
            'name' => ['required', 'string', 'max:255', Rule::unique('products')->where('brand', (string) $request->brand)->where('branch_id', $request->user()->activeBranchId())->ignore($product->id)],
            'brand' => ['nullable', 'string', 'max:100'],
            'unit' => ['required', 'string', 'max:20'],
            'sell_price' => $money,
            'avg_cost' => $money,
            'units' => ['present', 'array'],
            'units.*.name' => ['required', 'string', 'max:20', 'distinct:ignore_case', 'different:unit'],
            'units.*.factor' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'units.*.sell_price' => $money,
        ]);

        $data['brand'] = $data['brand'] ?? '';

        return DB::transaction(function () use ($data, $product) {
            if ($product->exists) {
                $product = Product::lockForUpdate()->findOrFail($product->id);
            }

            // HPP hanya boleh diisi manual selama stok masih kosong
            if ((float) $product->stock > 0) {
                unset($data['avg_cost']);
            }

            $product->fill($data);
            $product->save();
            $product->units()->delete();
            $product->units()->createMany($data['units']);

            return $product->load('units');
        });
    }

    // Satuan dasar diganti ke satuan yang lebih kecil (ton -> kg); semua angka lama dikonversi
    public function split(Request $request, Product $product)
    {
        $data = $request->validate([
            'unit' => ['required', 'string', 'max:20'],
            'factor' => ['required', 'numeric', 'gt:1', 'max:1000000'],
            'sell_price' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
        ]);

        DB::transaction(function () use ($data, $product) {
            $p = Product::lockForUpdate()->findOrFail($product->id);
            $old = $p->unit;
            $n = (float) $data['factor'];
            abort_if($data['unit'] === $old || $p->units()->where('name', $data['unit'])->exists(), 422, 'Satuan itu sudah dipakai produk ini.');

            foreach ($p->units()->get() as $u) {
                $u->update(['factor' => $u->factor * $n]);
            }
            if ((float) $p->sell_price > 0) {
                $p->units()->create(['name' => $old, 'factor' => $n, 'sell_price' => $p->sell_price]);
            } else {
                $p->units()->create(['name' => $old, 'factor' => $n, 'sell_price' => $data['sell_price'] * $n]);
            }

            // $n sudah divalidasi sebagai angka, aman dipakai di ekspresi
            DB::table('stock_ins')->where('product_id', $p->id)
                ->update(['qty' => DB::raw("qty * $n"), 'buy_price' => DB::raw("buy_price / $n")]);
            DB::table('stock_movements')->where('product_id', $p->id)
                ->update(['qty' => DB::raw("qty * $n"), 'stock_after' => DB::raw("stock_after * $n")]);
            DB::table('sale_items')->where('product_id', $p->id)->update([
                'qty' => DB::raw("qty * $n"), 'cost_price' => DB::raw("cost_price / $n"),
                'sell_price' => DB::raw("sell_price / $n"), 'margin' => DB::raw("margin / $n"),
            ]);
            DB::table('products')->where('id', $p->id)->update([
                'unit' => $data['unit'], 'stock' => DB::raw("stock * $n"), 'min_stock' => DB::raw("min_stock * $n"),
                'avg_cost' => round($p->avg_cost / $n, 2), 'sell_price' => $data['sell_price'], 'updated_at' => now(),
            ]);
        });

        return response()->noContent();
    }
}
