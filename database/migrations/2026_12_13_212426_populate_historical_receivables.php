<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $timezone = config('app.report_timezone');
        $today = CarbonImmutable::now($timezone)->startOfDay();
        DB::transaction(function () use ($timezone, $today): void {
            $payments = DB::table('sale_payments')->join('sales', 'sales.id', '=', 'sale_payments.sale_id')
                ->join('payment_methods', 'payment_methods.id', '=', 'sale_payments.payment_method_id')
                ->leftJoin('receivables', 'receivables.sale_payment_id', '=', 'sale_payments.id')
                ->where('sales.status', 'finalized')->whereNotNull('sales.finalized_at')
                ->whereIn('payment_methods.code', ['pix', 'debit', 'credit'])->whereNull('receivables.id')
                ->select('sale_payments.id', 'sales.finalized_at', 'payment_methods.code')->orderBy('sale_payments.id')->get();
            foreach ($payments as $payment) {
                $due = CarbonImmutable::parse($payment->finalized_at, 'UTC')->setTimezone($timezone)->startOfDay();
                if ($payment->code === 'debit') {
                    do {
                        $due = $due->addDay();
                    } while ($due->isWeekend());
                } elseif ($payment->code === 'credit') {
                    $due = $due->addDays(30);
                }
                $received = $due->lessThanOrEqualTo($today) ? $due->toDateString() : null;
                DB::table('receivables')->insert([
                    'sale_payment_id' => $payment->id, 'due_on' => $due->toDateString(), 'received_on' => $received,
                    'settlement_type' => $received ? 'automatic' : null, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        throw new LogicException('A reversão apagaria recebimentos que podem ter sido alterados após a migração.');
    }
};
