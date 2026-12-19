<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleAdjustmentService
{
    public function rows(string $start, string $end, array $productIds = [], array $methodIds = []): array
    {
        $timezone = config('app.report_timezone');
        $from = CarbonImmutable::createFromFormat('!Y-m-d', $start, $timezone)->utc()->format('Y-m-d H:i:s');
        $until = CarbonImmutable::createFromFormat('!Y-m-d', $end, $timezone)->addDay()->utc()->format('Y-m-d H:i:s');

        $items = DB::table('sale_items as i')
            ->join('sales as s', 's.id', '=', 'i.sale_id')
            ->where('s.status', 'finalized')
            ->whereRaw('COALESCE(s.sold_at, s.finalized_at) >= ?', [$from])
            ->whereRaw('COALESCE(s.sold_at, s.finalized_at) < ?', [$until])
            ->when($productIds !== [], fn ($query) => $query->whereIn('i.product_id', $productIds))
            ->select('i.id', 'i.product_id', 'i.product_name', 'i.quantity')
            ->orderBy('i.id')->get()->map(fn ($row) => (array) $row)->all();
        $allocations = DB::table('sale_item_allocations as a')
            ->join('sale_items as i', 'i.id', '=', 'a.sale_item_id')
            ->join('sales as s', 's.id', '=', 'i.sale_id')
            ->where('s.status', 'finalized')
            ->whereRaw('COALESCE(s.sold_at, s.finalized_at) >= ?', [$from])
            ->whereRaw('COALESCE(s.sold_at, s.finalized_at) < ?', [$until])
            ->when($productIds !== [], fn ($query) => $query->whereIn('i.product_id', $productIds))
            ->select('a.id', 'a.sale_item_id', 'i.product_id', 'i.product_name', 'a.quantity', 'a.unit_cost_cents')
            ->orderBy('a.id')->get()->map(fn ($row) => (array) $row)->all();
        $payments = DB::table('sale_payments as p')
            ->join('sales as s', 's.id', '=', 'p.sale_id')
            ->where('s.status', 'finalized')
            ->whereRaw('COALESCE(s.sold_at, s.finalized_at) >= ?', [$from])
            ->whereRaw('COALESCE(s.sold_at, s.finalized_at) < ?', [$until])
            ->when($methodIds !== [], fn ($query) => $query->whereIn('p.payment_method_id', $methodIds))
            ->select('p.id', 'p.payment_method_id', 'p.payment_method_name', 'p.amount_cents', 'p.fee_basis_points', 'p.fee_cents')
            ->orderBy('p.id')->get()->map(fn ($row) => (array) $row)->all();

        return ['items' => $items, 'allocations' => $allocations, 'payments' => $payments];
    }

    public function preview(array $input): array
    {
        $costs = $this->parseValues($input['costs'] ?? []);
        $fees = $this->parseValues($input['fees'] ?? []);
        if ($costs === [] && $fees === []) {
            throw ValidationException::withMessages(['adjustments' => 'Informe pelo menos um custo ou uma taxa.']);
        }
        $all = $this->rows($input['start'], $input['end']);
        $products = collect($all['items'])->pluck('product_id')->map(fn ($id) => (int) $id)->unique()->all();
        $methods = collect($all['payments'])->pluck('payment_method_id')->map(fn ($id) => (int) $id)->unique()->all();
        if (array_diff(array_keys($costs), $products) || array_diff(array_keys($fees), $methods)) {
            throw ValidationException::withMessages(['adjustments' => 'Há produtos ou pagamentos que não pertencem ao período. Consulte novamente.']);
        }
        foreach ($all['items'] as $item) {
            if (array_key_exists($item['product_id'], $costs)) {
                $allocated = collect($all['allocations'])->where('sale_item_id', $item['id'])->sum('quantity');
                if ($allocated !== $item['quantity']) {
                    throw ValidationException::withMessages(['adjustments' => 'Há itens com alocações de estoque incompletas. Não foi possível corrigir os custos.']);
                }
            }
        }

        return [
            'start' => $input['start'], 'end' => $input['end'], 'costs' => $costs, 'fees' => $fees,
            'items' => array_values(array_filter($all['items'], fn ($row) => array_key_exists($row['product_id'], $costs))),
            'allocations' => array_values(array_filter($all['allocations'], fn ($row) => array_key_exists($row['product_id'], $costs))),
            'payments' => array_values(array_filter($all['payments'], fn ($row) => array_key_exists($row['payment_method_id'], $fees))),
        ];
    }

    public function apply(array $preview): void
    {
        DB::transaction(function () use ($preview): void {
            $current = $this->rows($preview['start'], $preview['end'], array_keys($preview['costs']), array_keys($preview['fees']));
            $currentAllocations = $preview['costs'] === [] ? [] : $current['allocations'];
            $currentPayments = $preview['fees'] === [] ? [] : $current['payments'];
            $currentItems = $preview['costs'] === [] ? [] : $current['items'];
            if ($currentItems !== $preview['items'] || $currentAllocations !== $preview['allocations'] || $currentPayments !== $preview['payments']) {
                throw ValidationException::withMessages(['adjustments' => 'As vendas ou os valores mudaram desde a prévia. Consulte o período novamente.']);
            }
            foreach ($preview['allocations'] as $row) {
                DB::table('sale_item_allocations')->where('id', $row['id'])->update(['unit_cost_cents' => $preview['costs'][$row['product_id']]]);
            }
            foreach ($preview['payments'] as $row) {
                $rate = $preview['fees'][$row['payment_method_id']];
                $fee = intdiv($row['amount_cents'] * $rate + 5000, 10000);
                DB::table('sale_payments')->where('id', $row['id'])->update(['fee_basis_points' => $rate, 'fee_cents' => $fee, 'updated_at' => now()]);
            }
        });
    }

    private function parseValues(array $values): array
    {
        $result = [];
        foreach ($values as $id => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            if (! ctype_digit((string) $id) || (int) $id < 1) {
                throw ValidationException::withMessages(['adjustments' => 'Produto ou pagamento inválido.']);
            }
            $parts = explode('.', str_replace(',', '.', $value));
            $result[(int) $id] = (int) $parts[0] * 100 + (int) str_pad($parts[1] ?? '', 2, '0');
        }

        return $result;
    }
}
