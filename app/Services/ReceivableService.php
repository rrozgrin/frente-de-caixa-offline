<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class ReceivableService
{
    public function createForPayment(int $paymentId, int $methodId, ?CarbonImmutable $soldAt = null): void
    {
        $terms = DB::table('receipt_terms')->where('payment_method_id', $methodId)->first();
        if (! $terms) {
            return;
        }
        $timezone = config('app.report_timezone');
        $today = CarbonImmutable::now($timezone)->startOfDay();
        $due = ($soldAt ?? $today)->setTimezone($timezone)->startOfDay();
        if ($terms->day_type === 'business') {
            $count = 0;
            while ($count < $terms->days) {
                $due = $due->addDay();
                if (! $due->isWeekend()) {
                    $count++;
                }
            }
        } else {
            $due = $due->addDays($terms->days);
        }
        $received = $due->lessThanOrEqualTo($today) ? $due->toDateString() : null;
        DB::table('receivables')->insert([
            'sale_payment_id' => $paymentId, 'due_on' => $due->toDateString(), 'received_on' => $received,
            'settlement_type' => $received ? 'automatic' : null, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function settleDue(): void
    {
        $today = CarbonImmutable::now(config('app.report_timezone'))->toDateString();
        $due = DB::table('receivables')->whereNull('received_on')->where('automatic_suspended', false)->where('due_on', '<=', $today)
            ->whereExists(fn (Builder $query) => $query->selectRaw('1')->from('sale_payments')->join('sales', 'sales.id', '=', 'sale_payments.sale_id')
                ->whereColumn('sale_payments.id', 'receivables.sale_payment_id')->where('sales.status', 'finalized'));
        if ((clone $due)->exists()) {
            $due->update(['received_on' => DB::raw('due_on'), 'settlement_type' => 'automatic', 'updated_at' => now()]);
        }
    }
}
