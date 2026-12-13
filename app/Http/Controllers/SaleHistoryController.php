<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaleHistoryFilterRequest;
use App\Models\Sale;
use App\Services\SaleService;
use Carbon\CarbonImmutable;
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
        $dateColumn = "CASE WHEN status = 'canceled' THEN COALESCE(canceled_at, created_at) ELSE COALESCE(finalized_at, created_at) END";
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

        return view('sales.history', compact('sales', 'total', 'filters', 'timezone'));
    }

    public function show(Sale $sale): View
    {
        abort_unless(in_array($sale->status, ['finalized', 'canceled'], true), 404);
        $items = DB::table('sale_items')->where('sale_id', $sale->id)->orderBy('id')->get();
        $allocations = DB::table('sale_item_allocations')
            ->join('sale_items', 'sale_items.id', '=', 'sale_item_allocations.sale_item_id')
            ->where('sale_items.sale_id', $sale->id)
            ->select('sale_item_allocations.sale_item_id', 'sale_item_allocations.stock_entry_id', 'sale_item_allocations.quantity', 'sale_item_allocations.unit_cost_cents')
            ->orderBy('sale_item_allocations.id')
            ->get()
            ->groupBy('sale_item_id');
        $payments = DB::table('sale_payments')->where('sale_id', $sale->id)->orderBy('id')->get();
        $timezone = config('app.report_timezone');

        return view('sales.history-detail', compact('sale', 'items', 'allocations', 'payments', 'timezone'));
    }
}
