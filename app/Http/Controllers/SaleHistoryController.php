<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaleHistoryFilterRequest;
use App\Models\Sale;
use App\Services\SaleService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SaleHistoryController extends Controller
{
    public function cancelFinalized(Request $request, Sale $sale, SaleService $sales): RedirectResponse
    {
        $request->validate(['confirm' => ['accepted']]);
        if (! $sales->cancelFinalized($sale)) {
            return redirect()->route('sale-history.show', $sale)->withErrors(['sale' => 'A venda já foi cancelada ou não está finalizada.']);
        }

        return redirect()->route('sale-history.show', $sale)->with('status', 'Venda cancelada e estoque devolvido.');
    }

    public function index(SaleHistoryFilterRequest $request): View
    {
        $filters = $request->validated();
        $timezone = config('app.report_timezone');
        $query = Sale::query()->whereIn('status', ['finalized', 'canceled']);
        if (! empty($filters['number'])) {
            $query->whereKey($filters['number']);
        }
        $dateColumn = "CASE WHEN status = 'canceled' THEN COALESCE(canceled_at, created_at) ELSE COALESCE(sold_at, finalized_at, created_at) END";
        if (! empty($filters['start'])) {
            $start = CarbonImmutable::createFromFormat('!Y-m-d', $filters['start'], $timezone)->utc();
            $query->whereRaw("$dateColumn >= ?", [$start->format('Y-m-d H:i:s')]);
        }
        if (! empty($filters['end'])) {
            $end = CarbonImmutable::createFromFormat('!Y-m-d', $filters['end'], $timezone)->addDay()->utc();
            $query->whereRaw("$dateColumn < ?", [$end->format('Y-m-d H:i:s')]);
        }
        $total = (int) (clone $query)->where('status', 'finalized')->sum('total_cents');
        $sales = $query->orderByDesc('id')->paginate(20)->withQueryString();
        $saleCosts = DB::table('sale_items')
            ->leftJoinSub($this->itemCosts(), 'costs', 'costs.sale_item_id', '=', 'sale_items.id')
            ->whereIn('sale_id', $sales->getCollection()->pluck('id'))
            ->select('sale_id')
            ->selectRaw('SUM(COALESCE(costs.cost_cents, 0)) AS cost_cents')
            ->selectRaw('SUM(CASE WHEN COALESCE(costs.allocated_units, 0) <> sale_items.quantity THEN 1 ELSE 0 END) AS incomplete_items')
            ->groupBy('sale_id')->get()->keyBy('sale_id');

        return view('sales.history', compact('sales', 'total', 'filters', 'timezone', 'saleCosts'));
    }

    public function show(Sale $sale): View
    {
        abort_unless(in_array($sale->status, ['finalized', 'canceled'], true), 404);
        $items = DB::table('sale_items')
            ->leftJoinSub($this->itemCosts(), 'costs', 'costs.sale_item_id', '=', 'sale_items.id')
            ->where('sale_items.sale_id', $sale->id)
            ->select('sale_items.*', 'costs.allocated_units', 'costs.cost_cents')
            ->orderBy('sale_items.id')->get();
        $payments = DB::table('sale_payments')->where('sale_id', $sale->id)->orderBy('id')->get();
        $timezone = config('app.report_timezone');

        return view('sales.history-detail', compact('sale', 'items', 'payments', 'timezone'));
    }

    private function itemCosts(): Builder
    {
        return DB::table('sale_item_allocations')->select('sale_item_id')
            ->selectRaw('SUM(quantity) AS allocated_units, SUM(quantity * unit_cost_cents) AS cost_cents')
            ->groupBy('sale_item_id');
    }
}
