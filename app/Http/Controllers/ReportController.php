<?php

namespace App\Http\Controllers;

use App\Models\{AllocationType, Sale, StockIn};
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate([
            'period' => ['required', 'in:week,month,year'],
            'date' => ['required', 'date_format:Y-m-d'],
        ]);

        $tz = 'Asia/Jakarta';
        $date = Carbon::parse($data['date'], $tz);
        $from = $date->copy()->startOf($data['period']);
        $to = $date->copy()->endOf($data['period']);
        $format = $data['period'] === 'year' ? 'Y-m' : 'Y-m-d';
        $appTz = config('app.timezone');

        $sales = Sale::with('allocations')->where('status', 'selesai')
            ->whereBetween('created_at', [$from->copy()->setTimezone($appTz), $to->copy()->setTimezone($appTz)])
            ->orderBy('created_at')->get();

        $sum = function ($rows) {
            $omzet = $rows->sum(fn ($s) => (float) $s->total);
            $hpp = $rows->sum(fn ($s) => (float) $s->total_cost);
            [$done, $pending] = $rows->partition(fn ($s) => $s->allocations->isNotEmpty());

            return [
                'count' => $rows->count(),
                'omzet' => round($omzet, 2),
                'hpp' => round($hpp, 2),
                'profit' => round($omzet - $hpp, 2),
                'margin' => round($done->sum(fn ($s) => $s->total - $s->total_cost - $s->allocations->sum('amount')), 2),
                'pending' => round($pending->sum(fn ($s) => $s->total - $s->total_cost), 2),
            ];
        };

        $allocations = $sales->flatMap->allocations;

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'summary' => $sum($sales),
            'allocations' => AllocationType::forBranch($request->user()->activeBranchId())->orderBy('id')->get()
                ->filter(fn ($t) => $t->is_active || $allocations->where('allocation_type_id', $t->id)->sum('amount') > 0)
                ->values()->map(fn ($t) => [
                'name' => $t->name,
                'amount' => round($allocations->where('allocation_type_id', $t->id)->sum('amount'), 2),
            ]),
            'purchases' => round(StockIn::whereDate('date', '>=', $from->toDateString())->whereDate('date', '<=', $to->toDateString())
                ->get()->sum(fn ($s) => $s->qty * $s->buy_price), 2),
            'rows' => $sales->groupBy(fn ($s) => $s->created_at->copy()->setTimezone($tz)->format($format))
                ->map(fn ($rows, $key) => ['label' => $key] + $sum($rows))->values(),
        ];
    }
}
