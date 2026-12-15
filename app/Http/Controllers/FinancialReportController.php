<?php

namespace App\Http\Controllers;

use App\Http\Requests\FinancialReportRequest;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FinancialReportController extends Controller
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

        $totals = DB::transaction(function () use ($from, $until, $start, $end): array {
            $sales = DB::table('sales')->where('status', 'finalized')->whereRaw('COALESCE(sold_at, finalized_at) >= ?', [$from])->whereRaw('COALESCE(sold_at, finalized_at) < ?', [$until]);
            $revenue = (int) (clone $sales)->sum('total_cents');
            $saleIds = (clone $sales)->select('id');
            $cost = (int) DB::table('sale_item_allocations')->join('sale_items', 'sale_items.id', '=', 'sale_item_allocations.sale_item_id')
                ->whereIn('sale_items.sale_id', $saleIds)->selectRaw('COALESCE(SUM(sale_item_allocations.quantity * sale_item_allocations.unit_cost_cents), 0) AS total')->value('total');
            $fees = (int) DB::table('sale_payments')->whereIn('sale_id', $saleIds)->sum('fee_cents');
            $payments = DB::table('sale_payments')->whereIn('sale_id', $saleIds)
                ->select('payment_method_id', 'payment_method_name')
                ->selectRaw('SUM(amount_cents) AS gross_cents, SUM(fee_cents) AS fees_cents')
                ->groupBy('payment_method_id', 'payment_method_name')
                ->orderBy('payment_method_name')->get();
            $losses = DB::table('stock_losses')->where('created_at', '>=', $from)->where('created_at', '<', $until)
                ->whereNotExists(fn (Builder $query) => $query->selectRaw('1')->from('stock_loss_corrections')->whereColumn('stock_loss_corrections.stock_loss_id', 'stock_losses.id'));
            $lossCost = (int) (clone $losses)->sum('cost_cents');
            $lostRevenue = (int) (clone $losses)->selectRaw('COALESCE(SUM(quantity * unit_sale_price_cents), 0) AS total')->value('total');
            $expenses = (int) DB::table('expenses')->where('expense_date', '>=', $start)->where('expense_date', '<=', $end)->sum('amount_cents');

            return ['revenue' => $revenue, 'cost' => $cost, 'fees' => $fees, 'payments' => $payments, 'loss_cost' => $lossCost, 'lost_revenue' => $lostRevenue, 'expenses' => $expenses, 'result' => $revenue - $cost - $fees - $lossCost - $expenses];
        });

        return view('reports.financial', compact('totals', 'start', 'end', 'timezone'));
    }
}
