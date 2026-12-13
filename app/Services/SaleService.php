<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleService
{
    public function finalize(Sale $sale, string $paymentCode, ?int $received, StockService $stock): array
    {
        return DB::transaction(function () use ($sale, $paymentCode, $received, $stock): array {
            $locked = DB::table('sales')->where('id', $sale->id)->where('status', 'open')->update(['updated_at' => now()]);
            if (! $locked) {
                throw ValidationException::withMessages(['sale' => 'Esta venda já foi encerrada.']);
            }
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
            $method = DB::table('payment_methods')->where('code', $paymentCode)->first();
            if (! $method) {
                throw ValidationException::withMessages(['payment_method' => 'Forma de pagamento inválida.']);
            }
            if ($paymentCode === 'cash' && ($received === null || $received < $total)) {
                throw ValidationException::withMessages(['received_amount' => 'O valor recebido é menor que o total da venda.']);
            }
            foreach ($items as $item) {
                $product = Product::query()->findOrFail($item->product_id);
                $result = $stock->allocateForSale($product, $item->quantity);
                foreach ($result['allocations'] as $allocation) {
                    DB::table('sale_item_allocations')->insert(['sale_item_id' => $item->id] + $allocation);
                }
            }
            $fee = intdiv($total * $method->fee_basis_points + 5000, 10000);
            $change = $paymentCode === 'cash' ? $received - $total : null;
            $paymentId = DB::table('sale_payments')->insertGetId([
                'sale_id' => $sale->id, 'payment_method_id' => $method->id, 'payment_method_name' => $method->name,
                'amount_cents' => $total, 'received_amount_cents' => $paymentCode === 'cash' ? $received : null,
                'change_amount_cents' => $change, 'fee_basis_points' => $method->fee_basis_points, 'fee_cents' => $fee,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            app(ReceivableService::class)->createForPayment($paymentId, $method->id);
            $sessionId = DB::table('cash_sessions')->where('status', 'open')->value('id');
            DB::table('sales')->where('id', $sale->id)->update(['status' => 'finalized', 'total_cents' => $total, 'cash_session_id' => $sessionId, 'finalized_at' => now(), 'updated_at' => now()]);

            return ['change_cents' => $change];
        });
    }

    public function setItemQuantity(Sale $sale, Product $product, int $quantity): array
    {
        return DB::transaction(function () use ($sale, $product, $quantity): array {
            $locked = DB::table('sales')->where('id', $sale->id)->where('status', 'open')->update(['updated_at' => now()]);
            if (! $locked) {
                throw ValidationException::withMessages(['sale' => 'A venda não está aberta.']);
            }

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
        $now = now();
        DB::insert("INSERT INTO sales (status, total_cents, created_at, updated_at) VALUES ('open', 0, ?, ?) ON CONFLICT (status) WHERE status = 'open' DO NOTHING", [$now, $now]);

        return Sale::query()->where('status', 'open')->firstOrFail();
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
