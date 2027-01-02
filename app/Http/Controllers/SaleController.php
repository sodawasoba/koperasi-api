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
            'members' => Member::where('is_active', true)->select('id', 'code', 'name')->withDebt()->orderBy('name')->get(),
            'products' => Product::with('units')->where('sell_price', '>', 0)->where('stock', '>', 0)->orderBy('name')->orderBy('brand')->get(['id', 'name', 'brand', 'unit', 'stock', 'sell_price']),
        ];
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'member_id' => ['required', \Illuminate\Validation\Rule::exists('members', 'id')->where('branch_id', $request->user()->activeBranchId())],
            'paid' => ['nullable', 'numeric', 'min:0', 'required_if_accepted:credit'],
            'credit' => ['sometimes', 'boolean'],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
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
            $short = $paid < round($total, 2);
            if ($short && empty($data['credit'])) {
                throw ValidationException::withMessages(['paid' => 'Uang bayar kurang dari total.']);
            }

            $sale->update(['total' => $total, 'total_cost' => $cost, 'paid' => $paid, 'due_date' => $short ? ($data['due_date'] ?? null) : null]);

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
            'types' => AllocationType::forBranch(request()->user()->activeBranchId())->orderBy('id')->get(['id', 'name', 'is_active']),
            'savings' => DB::table('member_savings')->where('member_id', $member->id)->sum('amount'),
            'sales' => Sale::with('allocations')->where('member_id', $member->id)->latest('id')->get(),
        ];
    }

    // Riwayat hari ini (WIB). Kasir hanya melihat miliknya; HPP tidak pernah dikirim
    public function today(Request $request)
    {
        $user = $request->user();
        $start = now('Asia/Jakarta')->startOfDay()->setTimezone(config('app.timezone'));
        $own = fn ($q) => $q->when($user->role === 'kasir', fn ($q) => $q->where('user_id', $user->id));

        $sales = $own(Sale::query())->where('created_at', '>=', $start)->latest('id')->get();
        $later = DB::table('sale_payments')->whereIn('sale_id', $sales->pluck('id'))
            ->selectRaw('sale_id, sum(amount) as total')->groupBy('sale_id')->pluck('total', 'sale_id');
        // Cicilan yang diterima hari ini, dibatasi ke cabang lewat daftar penjualan cabang
        $installments = (float) $own(DB::table('sale_payments')->where('created_at', '>=', $start))
            ->whereIn('sale_id', Sale::pluck('id'))->sum('amount');
        // Uang yang diterima saat transaksi, tanpa kembalian dan tanpa cicilan susulan
        $cash = $sales->sum(fn ($s) => min((float) $s->paid, (float) $s->total) - (float) ($later[$s->id] ?? 0));

        return [
            'summary' => [
                'count' => $sales->count(),
                'total' => (float) $sales->sum('total'),
                'cash' => $cash,
                'installments' => $installments,
                'debt' => (float) $sales->sum(fn ($s) => max(0, $s->total - $s->paid)),
            ],
            'sales' => $sales->map(fn ($s) => [
                'id' => $s->id, 'invoice_no' => $s->invoice_no, 'time' => $s->created_at->toIso8601String(),
                'member' => Member::find($s->member_id)?->name,
                'cashier' => DB::table('users')->where('id', $s->user_id)->value('name'),
                'total' => (float) $s->total, 'paid' => (float) $s->paid,
            ]),
        ];
    }

    // Daftar kekurangan bayar, yang jatuh temponya paling dekat di atas
    public function debts()
    {
        return Sale::whereColumn('paid', '<', 'total')
            ->orderByRaw('due_date is null')->orderBy('due_date')->orderBy('id')->get()
            ->map(function ($s) {
                $member = Member::find($s->member_id);

                return [
                    'id' => $s->id, 'invoice_no' => $s->invoice_no, 'date' => $s->created_at->toIso8601String(),
                    'member' => $member?->name, 'code' => $member?->code, 'phone' => $member?->phone,
                    'total' => (float) $s->total, 'paid' => (float) $s->paid, 'due_date' => $s->due_date,
                ];
            });
    }

    public function pay(Request $request, Sale $sale)
    {
        $data = $request->validate(['amount' => ['required', 'numeric', 'gt:0']]);

        DB::transaction(function () use ($data, $sale, $request) {
            $sale = Sale::lockForUpdate()->findOrFail($sale->id);
            if (round((float) $data['amount'], 2) > round((float) $sale->total - (float) $sale->paid, 2)) {
                throw ValidationException::withMessages(['amount' => 'Jumlah melebihi sisa utang.']);
            }
            $sale->update(['paid' => (float) $sale->paid + (float) $data['amount']]);
            DB::table('sale_payments')->insert([
                'sale_id' => $sale->id, 'user_id' => $request->user()->id, 'amount' => $data['amount'],
                'created_at' => now(), 'updated_at' => now(),
            ]);
        });

        return response()->noContent();
    }

    public function allocate(Request $request, Sale $sale)
    {
        $data = $request->validate([
            'allocations' => ['required', 'array'],
            'allocations.*.allocation_type_id' => ['required', 'distinct', \Illuminate\Validation\Rule::exists('allocation_types', 'id')->where(
                fn ($q) => $q->where(fn ($q) => $q->whereNull('branch_id')->orWhere('branch_id', $request->user()->activeBranchId())))],
            'allocations.*.amount' => ['required', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($data, $sale) {
            $sale = Sale::lockForUpdate()->findOrFail($sale->id);
            $profit = round((float) $sale->total - (float) $sale->total_cost, 2);

            if ((float) $sale->paid < (float) $sale->total) {
                throw ValidationException::withMessages(['allocations' => 'Keuntungan baru bisa dibagi setelah lunas.']);
            }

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
