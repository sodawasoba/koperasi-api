<?php

namespace App\Http\Controllers;

use App\Models\GoodsReceipt;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

// Semua respons di sini sengaja tanpa harga beli, HPP, maupun harga jual
class WarehouseController extends Controller
{
    public function stock()
    {
        return Product::orderBy('name')->orderBy('brand')->get(['id', 'name', 'brand', 'unit', 'stock', 'min_stock']);
    }

    public function index()
    {
        return [
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'products' => Product::with('units:id,product_id,name')->orderBy('name')->orderBy('brand')
                ->get(['id', 'name', 'brand', 'unit']),
            'receipts' => GoodsReceipt::with('supplier:id,name')
                ->orderByRaw("status <> 'menunggu'")->latest('id')->limit(100)->get(),
        ];
    }

    public function store(Request $request)
    {
        $branch = $request->user()->activeBranchId();
        $data = $request->validate([
            'supplier_id' => ['required', Rule::exists('suppliers', 'id')->where('is_active', 1)->where('branch_id', $branch)],
            'product_id' => ['nullable', Rule::exists('products', 'id')->where('branch_id', $branch)],
            'name' => ['required_without:product_id', 'nullable', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:100'],
            'unit' => ['required', 'string', 'max:20'],
            'qty' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'date' => ['required', 'date'],
            'invoice_no' => ['nullable', 'string', 'max:50'],
        ]);

        if (! empty($data['product_id'])) {
            $product = Product::findOrFail($data['product_id']);
            abort_unless($data['unit'] === $product->unit || $product->units()->where('name', $data['unit'])->exists(), 422, 'Satuan tidak terdaftar untuk produk ini.');
            [$data['name'], $data['brand']] = [$product->name, $product->brand];
        }
        $data['brand'] = $data['brand'] ?? '';

        \App\Support\SupplierInvoice::ensureNew($data['invoice_no'] ?? null, (int) $data['supplier_id'], $data['name'], $data['brand']);

        return GoodsReceipt::create($data + ['user_id' => $request->user()->id]);
    }

    // Manager mengisi harga: baru di sini stok bertambah
    public function price(Request $request, GoodsReceipt $receipt, StockInController $stockIns)
    {
        return DB::transaction(function () use ($request, $receipt, $stockIns) {
            $receipt = GoodsReceipt::lockForUpdate()->findOrFail($receipt->id);
            abort_unless($receipt->status === 'menunggu', 422, 'Penerimaan ini sudah diproses.');

            $product = $receipt->product_id
                ? Product::find($receipt->product_id)
                : Product::where('name', $receipt->name)->where('brand', $receipt->brand)->first();

            $request->merge([
                'supplier_id' => $receipt->supplier_id,
                'product_id' => $product?->id,
                'name' => $receipt->name,
                'brand' => $receipt->brand,
                'unit' => $product?->unit ?? $receipt->unit,
                'entry_unit' => $product && $product->unit !== $receipt->unit ? $receipt->unit : null,
                'qty' => $receipt->qty,
                'date' => substr((string) $receipt->date, 0, 10),
                'big_unit' => null,
                'invoice_no' => $receipt->invoice_no,
            ]);
            $receipt->update(['status' => 'selesai']);
            $stockIns->store($request);

            return response()->noContent();
        });
    }

    public function destroy(GoodsReceipt $receipt)
    {
        abort_unless($receipt->status === 'menunggu', 422, 'Penerimaan ini sudah diproses.');
        $receipt->delete();

        return response()->noContent();
    }
}
