<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockIn;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StockInController extends Controller
{
    public function index()
    {
        return [
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(),
            'products' => Product::with('units')
                ->select('id', 'name', 'brand', 'unit', 'stock', 'avg_cost', 'sell_price')
                ->addSelect(['last_buy_price' => StockIn::select('buy_price')
                    ->whereColumn('product_id', 'products.id')->latest('id')->limit(1)])
                ->orderBy('name')->orderBy('brand')->get(),
            'stock_ins' => StockIn::with('product:id,name,brand,unit', 'supplier:id,name')->latest('id')->limit(100)->get(),
        ];
    }

    public function storeSupplier(Request $request)
    {
        return Supplier::create($request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('suppliers')->where('branch_id', $request->user()->activeBranchId())],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:1000'],
        ]));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'supplier_id' => ['required', Rule::exists('suppliers', 'id')->where('is_active', 1)->where('branch_id', $request->user()->activeBranchId())],
            'product_id' => ['nullable', Rule::exists('products', 'id')->where('branch_id', $request->user()->activeBranchId())],
            'name' => ['required_without:product_id', 'nullable', 'string', 'max:255', Rule::when(empty($request->product_id), Rule::unique('products')->where('brand', (string) $request->brand)->where('branch_id', $request->user()->activeBranchId()))],
            'brand' => ['nullable', 'string', 'max:100'],
            'unit' => ['required_without:product_id', 'nullable', 'string', 'max:20'],
            'entry_unit' => ['nullable', 'string', 'max:20'],
            'qty' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'buy_price' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'new_sell_price' => ['nullable', 'numeric', 'gt:0', 'max:999999999999'],
            'date' => ['required', 'date'],
            'invoice_no' => ['nullable', 'string', 'max:50'],
            // Produk baru yang dibeli dalam satuan besar, misalnya ton, dan dijual juga per kg
            'big_unit' => ['nullable', 'array', 'prohibits:product_id'],
            'big_unit.name' => ['required_with:big_unit', 'string', 'max:20', 'different:unit'],
            'big_unit.factor' => ['required_with:big_unit', 'numeric', 'gt:1', 'max:999999999'],
            'big_unit.sell_price' => ['required_with:big_unit', 'numeric', 'gt:0', 'max:999999999999'],
        ]);
        abort_if(! empty($data['big_unit']) && $request->user()->role !== 'manager', 403, 'Hanya manager yang boleh mengubah harga jual.');

        // Hanya manager yang boleh mengubah harga jual
        abort_if(! empty($data['new_sell_price']) && $request->user()->role !== 'manager', 403, 'Hanya manager yang boleh mengubah harga jual.');

        return DB::transaction(function () use ($data, $request) {
            $product = ! empty($data['product_id'])
                ? Product::lockForUpdate()->findOrFail($data['product_id'])
                : Product::create(['sku' => 'PRD-'.strtoupper(Str::random(6)), 'name' => $data['name'], 'brand' => $data['brand'] ?? '', 'unit' => $data['unit']]);

            \App\Support\SupplierInvoice::ensureNew($data['invoice_no'] ?? null, (int) $data['supplier_id'], $product->name, (string) $product->brand);

            if (! empty($data['big_unit'])) {
                $product->units()->create($data['big_unit']);
                $data['entry_unit'] = $data['big_unit']['name'];
            }

            $unit = $data['entry_unit'] ?? $product->unit;
            $factor = $product->factorOf($unit);
            $qty = round((float) $data['qty'] * $factor, 3);
            $value = (float) $data['qty'] * (float) $data['buy_price'];

            $oldQty = (float) $product->stock;
            $newQty = $oldQty + $qty;

            // HPP rata-rata bergerak
            $product->avg_cost = round(($oldQty * (float) $product->avg_cost + $value) / $newQty, 2);
            $product->stock = $newQty;
            if (! empty($data['new_sell_price'])) {
                $product->sell_price = $data['new_sell_price'];
            }
            $product->save();

            $stockIn = StockIn::create([
                ...collect($data)->only('supplier_id', 'date', 'invoice_no')->all(),
                'qty' => $qty,
                'buy_price' => round($value / $qty, 2),
                'product_id' => $product->id,
                'user_id' => $request->user()->id,
            ]);

            DB::table('stock_movements')->insert([
                'product_id' => $product->id,
                'user_id' => $request->user()->id,
                'type' => 'masuk',
                'qty' => $qty,
                'stock_after' => $newQty,
                'reference_type' => StockIn::class,
                'reference_id' => $stockIn->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $stockIn;
        });
    }
}
