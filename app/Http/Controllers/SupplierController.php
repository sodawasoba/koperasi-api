<?php

namespace App\Http\Controllers;

use App\Models\StockIn;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SupplierController extends Controller
{
    public function index()
    {
        return Supplier::orderBy('name')->get();
    }

    public function update(Request $request, Supplier $supplier)
    {
        $supplier->update($request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('suppliers')->where('branch_id', $request->user()->activeBranchId())->ignore($supplier->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['required', 'boolean'],
        ]));

        return $supplier;
    }

    public function show(Supplier $supplier)
    {
        $mine = StockIn::with('product:id,name,unit')->where('supplier_id', $supplier->id)->orderBy('date')->orderBy('id')->get();

        // harga terakhir tiap supplier untuk produk yang dipasok supplier ini
        $latest = StockIn::with('supplier:id,name')->whereIn('product_id', $mine->pluck('product_id')->unique())
            ->orderByDesc('date')->orderByDesc('id')->get()
            ->unique(fn ($s) => $s->product_id.'-'.$s->supplier_id);

        return [
            'total' => round($mine->sum(fn ($s) => $s->qty * $s->buy_price), 2),
            'products' => $mine->groupBy('product_id')->map(fn ($rows) => [
                'name' => $rows->first()->product->name,
                'unit' => $rows->first()->product->unit,
                'qty' => round($rows->sum('qty'), 3),
                'total' => round($rows->sum(fn ($s) => $s->qty * $s->buy_price), 2),
                'prices' => $latest->where('product_id', $rows->first()->product_id)->sortBy('buy_price')
                    ->map(fn ($s) => ['supplier' => $s->supplier->name, 'price' => $s->buy_price])->values(),
            ])->values(),
        ];
    }
}
