<?php

namespace App\Http\Controllers;

use App\Http\Requests\FinancialReportRequest;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CashFlowReportController extends Controller
{
    public function index(FinancialReportRequest $request): View
    {
        $timezone = config('app.report_timezone');
        $today = CarbonImmutable::now($timezone);
        $filters = $request->validated();
        $start = $filters['start'] ?? $today->startOfMonth()->toDateString();
        $end = $filters['end'] ?? $today->toDateString();
        $from = CarbonImmutable::createFromFormat('!Y-m-d', $start, $timezone)->utc()->format('Y-m-d H:i:s');
        $until = CarbonImmutable::createFromFormat('!Y-m-d', $end, $timezone)->addDay()->utc()->format('Y-m-d H:i:s');
        $totals = DB::transaction(function () use ($from, $until, $start, $end): array {
            $cashSales = (int) DB::table('sale_payments')->join('sales', 'sales.id', '=', 'sale_payments.sale_id')
                ->join('payment_methods', 'payment_methods.id', '=', 'sale_payments.payment_method_id')
                ->where('sales.status', 'finalized')->where('payment_methods.code', 'cash')
                ->whereRaw('COALESCE(sales.sold_at, sales.finalized_at) >= ?', [$from])->whereRaw('COALESCE(sales.sold_at, sales.finalized_at) < ?', [$until])->sum('sale_payments.amount_cents');
            $received = (int) DB::table('receivables')->join('sale_payments', 'sale_payments.id', '=', 'receivables.sale_payment_id')
                ->join('sales', 'sales.id', '=', 'sale_payments.sale_id')->where('sales.status', 'finalized')
                ->where('receivables.received_on', '>=', $start)->where('receivables.received_on', '<=', $end)
                ->selectRaw('COALESCE(SUM(sale_payments.amount_cents - sale_payments.fee_cents), 0) AS total')->value('total');
            $expenses = (int) DB::table('expense_payments')->whereNull('voided_at')->where('paid_on', '>=', $start)->where('paid_on', '<=', $end)->sum('amount_cents');
            $manual = DB::table('cash_movements')->where('created_at', '>=', $from)->where('created_at', '<', $until)
                ->whereNotExists(fn (Builder $query) => $query->selectRaw('1')->from('expense_payments')->whereColumn('expense_payments.cash_movement_id', 'cash_movements.id'));
            $deposits = (int) (clone $manual)->where('type', 'deposit')->sum('amount_cents');
            $withdrawals = (int) (clone $manual)->where('type', 'withdrawal')->sum('amount_cents');

            return ['cash_sales' => $cashSales, 'received' => $received, 'expenses' => $expenses, 'deposits' => $deposits, 'withdrawals' => $withdrawals, 'net' => $cashSales + $received + $deposits - $expenses - $withdrawals];
        });

        return view('reports.cash-flow', compact('totals', 'start', 'end', 'timezone'));
    }
}
