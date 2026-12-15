<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Sale;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleService
{
    /**
     * @param  list<array{payment_method: string, amount_cents: ?int, received_cents: ?int}>  $payments
     * @return array{change_cents: ?int}
     */
    public function finalize(Sale $sale, array $payments, StockService $stock, ?string $saleDate = null): array
    {
        return DB::transaction(function () use ($sale, $payments, $stock, $saleDate): array {
            $locked = DB::table('sales')->where('id', $sale->id)->where('status', 'open')->update(['updated_at' => now()]);
            if (! $locked) {
                throw ValidationException::withMessages(['sale' => 'Esta venda já foi encerrada.']);
            }
            $sessionId = $this->requireOpenCashSession();
            $today = CarbonImmutable::now(config('app.report_timezone'));
            $soldAt = $saleDate && $saleDate !== $today->toDateString()
                ? CarbonImmutable::createFromFormat('!Y-m-d', $saleDate, config('app.report_timezone'))
                : null;
            $items = DB::table('sale_items')->where('sale_id', $sale->id)->orderBy('id')->get();
            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['sale' => 'Adicione produtos antes de finalizar.']);
            }
            $total = 0;
            foreach ($items as $item) {
                if ($item->quantity < 1 || $item->unit_price_cents < 0) {
                    throw ValidationException::withMessages(['sale' => 'A venda contém um item inválido.']);
                }
                $total += $item->quantity * $item->unit_price_cents;
            }
            if ($payments === []) {
                throw ValidationException::withMessages(['payments' => 'Informe pelo menos uma forma de pagamento.']);
            }
            $sum = 0;
            $preparedPayments = [];
            $totalChange = null;
            foreach ($payments as $payment) {
                $amount = $payment['amount_cents'];
                if ($amount === null && count($payments) === 1) {
                    $amount = $total;
                }
                if ($amount === null || $amount < 0) {
                    throw ValidationException::withMessages(['payments' => 'Informe o valor de cada pagamento.']);
                }
                $method = DB::table('payment_methods')->where('code', $payment['payment_method'])->first();
                if (! $method) {
                    throw ValidationException::withMessages(['payments' => 'Forma de pagamento inválida.']);
                }
                $received = $payment['received_cents'];
                $change = null;
                if ($payment['payment_method'] === 'cash') {
                    if ($received === null || $received < $amount) {
                        throw ValidationException::withMessages(['received_amount' => 'O valor recebido em dinheiro é menor que a parte paga em dinheiro.']);
                    }
                    $change = $received - $amount;
                    $totalChange = ($totalChange ?? 0) + $change;
                }
                $sum += $amount;
                $preparedPayments[] = ['method' => $method, 'amount' => $amount, 'received' => $received, 'change' => $change];
            }
            if ($sum !== $total) {
                throw ValidationException::withMessages(['payments' => 'A soma dos pagamentos deve ser igual ao total da venda.']);
            }
            foreach ($items as $item) {
                $product = Product::query()->findOrFail($item->product_id);
                $result = $stock->allocateForSale($product, $item->quantity);
                foreach ($result['allocations'] as $allocation) {
                    DB::table('sale_item_allocations')->insert(['sale_item_id' => $item->id] + $allocation);
                }
            }
            foreach ($preparedPayments as $payment) {
                $method = $payment['method'];
                $fee = intdiv($payment['amount'] * $method->fee_basis_points + 5000, 10000);
                $paymentId = DB::table('sale_payments')->insertGetId([
                    'sale_id' => $sale->id, 'payment_method_id' => $method->id, 'payment_method_name' => $method->name,
                    'amount_cents' => $payment['amount'], 'received_amount_cents' => $payment['received'],
                    'change_amount_cents' => $payment['change'], 'fee_basis_points' => $method->fee_basis_points, 'fee_cents' => $fee,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                app(ReceivableService::class)->createForPayment($paymentId, $method->id, $soldAt);
            }
            DB::table('sales')->where('id', $sale->id)->update(['status' => 'finalized', 'total_cents' => $total, 'cash_session_id' => $sessionId, 'sold_at' => $soldAt?->utc(), 'finalized_at' => now(), 'updated_at' => now()]);

            return ['change_cents' => $totalChange];
        });
    }

    public function clear(Sale $sale): bool
    {
        return DB::transaction(function () use ($sale): bool {
            $locked = DB::table('sales')->where('id', $sale->id)->where('status', 'open')
                ->update(['total_cents' => 0, 'updated_at' => now()]);
            if (! $locked) {
                return false;
            }

            DB::table('sale_items')->where('sale_id', $sale->id)->delete();

            return true;
        });
    }

    public function setItemQuantity(Sale $sale, Product $product, int $quantity): array
    {
        return DB::transaction(function () use ($sale, $product, $quantity): array {
            $locked = DB::table('sales')->where('id', $sale->id)->where('status', 'open')->update(['updated_at' => now()]);
            if (! $locked) {
                throw ValidationException::withMessages(['sale' => 'A venda não está aberta.']);
            }
            $this->requireOpenCashSession();

            $product = Product::query()->findOrFail($product->id);
            if ($quantity > 0 && (! $product->active || $quantity > $product->stock_quantity)) {
                throw ValidationException::withMessages(['quantity' => $product->active ? "Há apenas {$product->stock_quantity} unidades disponíveis." : 'Este produto está inativo.']);
            }

            $items = DB::table('sale_items');
            $item = $items->where('sale_id', $sale->id)->where('product_id', $product->id)->first();
            if ($quantity === 0) {
                DB::table('sale_items')->where('sale_id', $sale->id)->where('product_id', $product->id)->delete();
            } elseif ($item) {
                DB::table('sale_items')->where('id', $item->id)->update(['quantity' => $quantity, 'updated_at' => now()]);
            } else {
                DB::table('sale_items')->insert(['sale_id' => $sale->id, 'product_id' => $product->id, 'product_name' => $product->name, 'quantity' => $quantity, 'unit_price_cents' => $product->price_cents, 'created_at' => now(), 'updated_at' => now()]);
            }

            $total = (int) DB::table('sale_items')->where('sale_id', $sale->id)->selectRaw('COALESCE(SUM(quantity * unit_price_cents), 0) AS total')->value('total');
            DB::table('sales')->where('id', $sale->id)->update(['total_cents' => $total]);

            return ['quantity' => $quantity, 'total_cents' => $total, 'items' => DB::table('sale_items')->where('sale_id', $sale->id)->orderBy('id')->get()];
        });
    }

    public function open(): Sale
    {
        return DB::transaction(function (): Sale {
            $this->requireOpenCashSession();
            $now = now();
            DB::insert("INSERT INTO sales (status, total_cents, created_at, updated_at) VALUES ('open', 0, ?, ?) ON CONFLICT (status) WHERE status = 'open' DO NOTHING", [$now, $now]);

            return Sale::query()->where('status', 'open')->firstOrFail();
        });
    }

    private function requireOpenCashSession(): int
    {
        $id = DB::table('cash_sessions')->where('status', 'open')->value('id');
        if ($id === null) {
            throw ValidationException::withMessages(['cash_session' => 'Abra o caixa antes de iniciar ou continuar uma venda.']);
        }

        return (int) $id;
    }

    public function cancel(Sale $sale): bool
    {
        return Sale::query()->whereKey($sale->id)->where('status', 'open')->update([
            'status' => 'canceled', 'canceled_at' => now(), 'updated_at' => now(),
        ]) === 1;
    }

    public function cancelFinalized(Sale $sale): bool
    {
        return DB::transaction(function () use ($sale): bool {
            $locked = DB::table('sales')->where('id', $sale->id)->where('status', 'finalized')->update(['updated_at' => now()]);
            if (! $locked) {
                return false;
            }
            $incomplete = DB::table('sale_items as i')->where('i.sale_id', $sale->id)
                ->whereRaw('i.quantity <> COALESCE((SELECT SUM(a.quantity) FROM sale_item_allocations a WHERE a.sale_item_id = i.id), 0)')->exists();
            if ($incomplete) {
                throw ValidationException::withMessages(['sale' => 'Não foi possível estornar: as alocações de estoque estão incompletas.']);
            }

            return DB::table('sales')->where('id', $sale->id)->where('status', 'finalized')->update([
                'status' => 'canceled', 'canceled_at' => now(), 'updated_at' => now(),
            ]) === 1;
        });
    }
}
