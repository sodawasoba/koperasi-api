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
}
