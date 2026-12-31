<?php

namespace App\Http\Controllers;

use App\Models\{AllocationType, Member, Product, Sale};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SaleController extends Controller
{
    public function options()
    {
        return [
            'members' => Member::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']),
            'products' => Product::with('units')->where('sell_price', '>', 0)->where('stock', '>', 0)->orderBy('name')->orderBy('brand')->get(['id', 'name', 'brand', 'unit', 'stock', 'sell_price']),
        ];
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'member_id' => ['required', \Illuminate\Validation\Rule::exists('members', 'id')->where('branch_id', $request->user()->activeBranchId())],
            'paid' => ['nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'distinct', \Illuminate\Validation\Rule::exists('products', 'id')->where('branch_id', $request->user()->activeBranchId())],
            'items.*.unit' => ['nullable', 'string', 'max:20'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
        ]);

        return DB::transaction(function () use ($data, $request) {
            $userId = $request->user()->id;
            $sale = Sale::create([
                'invoice_no' => 'INV-'.now()->format('ymd').'-'.strtoupper(Str::random(6)),
                'member_id' => $data['member_id'], 'user_id' => $userId,
                'total' => 0, 'total_cost' => 0, 'paid' => 0,
            ]);
            $total = $cost = 0;
            $stamp = ['created_at' => now(), 'updated_at' => now()];

            foreach (collect($data['items'])->sortBy('product_id') as $item) {
                $p = Product::lockForUpdate()->findOrFail($item['product_id']);
                $unit = $item['unit'] ?? $p->unit;
                $factor = $p->factorOf($unit);
                $price = (float) ($unit === $p->unit ? $p->sell_price : $p->units()->where('name', $unit)->value('sell_price'));
                $qty = round((float) $item['qty'] * $factor, 3);

                if ($qty > (float) $p->stock || $price <= 0) {
                    throw ValidationException::withMessages(['items' => "Stok atau harga $p->name tidak mencukupi."]);
                }

                $subtotal = round((float) $item['qty'] * $price, 2);
                $total += $subtotal;
                $cost += round($qty * (float) $p->avg_cost, 2);
                $p->stock = round((float) $p->stock - $qty, 3);
                $p->save();

                DB::table('sale_items')->insert($stamp + [
                    'sale_id' => $sale->id, 'product_id' => $p->id, 'qty' => $qty,
                    'unit_name' => $unit, 'unit_qty' => $item['qty'], 'unit_price' => $price,
                    'sell_price' => round($price / $factor, 2), 'cost_price' => $p->avg_cost,
                    'margin' => round($price / $factor - (float) $p->avg_cost, 2), 'subtotal' => $subtotal,
                ]);
                DB::table('stock_movements')->insert($stamp + [
                    'product_id' => $p->id, 'user_id' => $userId, 'type' => 'jual', 'qty' => -$qty,
                    'stock_after' => $p->stock, 'reference_type' => Sale::class, 'reference_id' => $sale->id,
                ]);
            }

            $paid = (float) ($data['paid'] ?? $total);
            if ($paid < round($total, 2)) {
                throw ValidationException::withMessages(['paid' => 'Uang bayar kurang dari total.']);
            }

            $sale->update(['total' => $total, 'total_cost' => $cost, 'paid' => $paid]);

            return $sale;
        });
    }

    public function receipt(Sale $sale)
    {
        return [
            'invoice_no' => $sale->invoice_no,
            'date' => $sale->created_at->toIso8601String(),
            'member' => Member::find($sale->member_id)?->name,
            'cashier' => DB::table('users')->where('id', $sale->user_id)->value('name'),
            'total' => $sale->total,
            'paid' => $sale->paid,
            'items' => DB::table('sale_items')->join('products', 'products.id', '=', 'sale_items.product_id')
                ->where('sale_id', $sale->id)
                ->get(['sale_items.id', 'products.name', 'products.brand', 'unit_name', 'unit_qty', 'unit_price', 'subtotal'])
                ->map(function ($item) {
                    $item->name = trim("$item->name $item->brand");

                    return $item;
                }),
        ];
    }

    public function member(Member $member)
    {
        return [
            'types' => AllocationType::orderBy('id')->get(['id', 'name']),
            'savings' => DB::table('member_savings')->where('member_id', $member->id)->sum('amount'),
            'sales' => Sale::with('allocations')->where('member_id', $member->id)->latest('id')->get(),
        ];
    }

    public function allocate(Request $request, Sale $sale)
    {
        $data = $request->validate([
            'allocations' => ['required', 'array'],
            'allocations.*.allocation_type_id' => ['required', 'distinct', 'exists:allocation_types,id'],
            'allocations.*.amount' => ['required', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($data, $sale) {
            $sale = Sale::lockForUpdate()->findOrFail($sale->id);
            $profit = round((float) $sale->total - (float) $sale->total_cost, 2);

            if (round(array_sum(array_column($data['allocations'], 'amount')), 2) > $profit) {
                throw ValidationException::withMessages(['allocations' => 'Total pembagian melebihi keuntungan.']);
            }

            $sale->allocations()->delete();
            $sale->allocations()->createMany($data['allocations']);

            $savingIds = AllocationType::where('is_member_saving', true)->pluck('id');
            DB::table('member_savings')->updateOrInsert(['sale_id' => $sale->id], [
                'member_id' => $sale->member_id, 'type' => 'setor',
                'amount' => collect($data['allocations'])->whereIn('allocation_type_id', $savingIds)->sum('amount'),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        });

        return response()->noContent();
    }
}
