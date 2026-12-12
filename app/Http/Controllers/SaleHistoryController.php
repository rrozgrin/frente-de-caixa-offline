<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaleHistoryFilterRequest;
use App\Models\Sale;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SaleHistoryController extends Controller
{
    public function index(SaleHistoryFilterRequest $request): View
    {
        $filters = $request->validated();
        $timezone = config('app.report_timezone');
        $query = Sale::query()->whereIn('status', ['finalized', 'canceled']);
        if (! empty($filters['number'])) {
            $query->whereKey($filters['number']);
        }
        $dateColumn = 'COALESCE(finalized_at, canceled_at, created_at)';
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
        $payments = DB::table('sale_payments')->where('sale_id', $sale->id)->orderBy('id')->get();
        $timezone = config('app.report_timezone');

        return view('sales.history-detail', compact('sale', 'items', 'payments', 'timezone'));
    }
}
