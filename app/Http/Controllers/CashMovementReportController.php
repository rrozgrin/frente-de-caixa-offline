<?php

namespace App\Http\Controllers;

use App\Http\Requests\FinancialReportRequest;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CashMovementReportController extends Controller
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

        $report = DB::transaction(function () use ($from, $until): array {
            $cashSales = DB::table('sale_payments')
                ->join('sales', 'sales.id', '=', 'sale_payments.sale_id')
                ->join('payment_methods', 'payment_methods.id', '=', 'sale_payments.payment_method_id')
                ->where('sales.status', 'finalized')->where('payment_methods.code', 'cash')
                ->whereRaw('COALESCE(sales.sold_at, sales.finalized_at) >= ?', [$from])->whereRaw('COALESCE(sales.sold_at, sales.finalized_at) < ?', [$until]);
            $manual = DB::table('cash_movements')->where('created_at', '>=', $from)->where('created_at', '<', $until)
                ->whereNotExists(fn (Builder $query) => $query->selectRaw('1')->from('expense_payments')->whereColumn('expense_payments.cash_movement_id', 'cash_movements.id')->whereNotNull('expense_payments.voided_at'));
            $salesTotal = (int) (clone $cashSales)->sum('sale_payments.amount_cents');
            $deposits = (int) (clone $manual)->where('type', 'deposit')->sum('amount_cents');
            $withdrawals = (int) (clone $manual)->where('type', 'withdrawal')->sum('amount_cents');
            $salesRows = (clone $cashSales)->selectRaw("sale_payments.id AS entry_id, 'sale' AS kind, COALESCE(sales.sold_at, sales.finalized_at) AS occurred_at, sale_payments.amount_cents AS amount_cents, sales.id AS sale_id, sales.cash_session_id AS cash_session_id, NULL AS description");
            $manualRows = (clone $manual)->selectRaw('id AS entry_id, type AS kind, created_at AS occurred_at, amount_cents, NULL AS sale_id, cash_session_id, description');
            $rows = DB::query()->fromSub($salesRows->unionAll($manualRows), 'entries')
                ->orderByDesc('occurred_at')->orderByDesc('kind')->orderByDesc('entry_id')->simplePaginate(30)->withQueryString();

            return ['sales' => $salesTotal, 'deposits' => $deposits, 'withdrawals' => $withdrawals, 'net' => $salesTotal + $deposits - $withdrawals, 'rows' => $rows];
        });

        return view('reports.cash-movements', compact('report', 'start', 'end', 'timezone'));
    }
}
