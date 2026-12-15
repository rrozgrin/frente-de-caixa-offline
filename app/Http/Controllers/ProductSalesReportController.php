<?php

namespace App\Http\Controllers;

use App\Http\Requests\FinancialReportRequest;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProductSalesReportController extends Controller
{
    public function index(FinancialReportRequest $request): View
    {
        $timezone = config('app.report_timezone');
        $today = CarbonImmutable::now($timezone);
        $filters = $request->validated();
        $start = $filters['start'] ?? $today->startOfMonth()->format('Y-m-d');
        $end = $filters['end'] ?? $today->format('Y-m-d');
        $from = CarbonImmutable::createFromFormat('!Y-m-d', $start, $timezone)->utc()->format('Y-m-d H:i:s');
        $until = CarbonImmutable::createFromFormat('!Y-m-d', $end, $timezone)->addDay()->utc()->format('Y-m-d H:i:s');

        $costs = DB::table('sale_item_allocations')->select('sale_item_id')
            ->selectRaw('SUM(quantity) AS allocated_units, SUM(quantity * unit_cost_cents) AS cost_cents')
            ->groupBy('sale_item_id');
        $products = DB::table('sale_items')->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->leftJoinSub($costs, 'costs', 'costs.sale_item_id', '=', 'sale_items.id')
            ->where('sales.status', 'finalized')->whereRaw('COALESCE(sales.sold_at, sales.finalized_at) >= ?', [$from])->whereRaw('COALESCE(sales.sold_at, sales.finalized_at) < ?', [$until])
            ->select('sale_items.product_id', 'sale_items.product_name')
            ->selectRaw('SUM(sale_items.quantity) AS units, SUM(sale_items.quantity * sale_items.unit_price_cents) AS revenue_cents, SUM(CASE WHEN COALESCE(costs.allocated_units, 0) <> sale_items.quantity THEN 1 ELSE 0 END) AS incomplete_items, SUM(COALESCE(costs.cost_cents, 0)) AS cost_cents')
            ->groupBy('sale_items.product_id', 'sale_items.product_name')->orderByDesc('units')->orderBy('sale_items.product_name')
            ->simplePaginate(20)->withQueryString();

        return view('reports.product-sales', compact('products', 'start', 'end', 'timezone'));
    }
}
