<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

class StockService
{
    /**
     * @return array{cost_cents: int, allocations: list<array{stock_entry_id: int, quantity: int, unit_cost_cents: int}>}
     */
    public function consume(Product $product, int $quantity): array
    {
        if ($quantity < 1) {
            throw ValidationException::withMessages(['quantity' => 'A quantidade deve ser maior que zero.']);
        }
        if (DB::transactionLevel() < 1) {
            throw new LogicException('A baixa deve ocorrer dentro de uma transação.');
        }

        $updated = DB::table('products')->where('id', $product->id)->where('stock_quantity', '>=', $quantity)
            ->decrement('stock_quantity', $quantity);
        if ($updated !== 1) {
            throw ValidationException::withMessages(['quantity' => 'Estoque insuficiente para esta operação.']);
        }

        $remaining = $quantity;
        $cost = 0;
        $allocations = [];
        $entries = DB::table('stock_entries')->where('product_id', $product->id)->where('remaining_quantity', '>', 0)->orderBy('id')->get();
        foreach ($entries as $entry) {
            $taken = min($remaining, $entry->remaining_quantity);
            DB::table('stock_entries')->where('id', $entry->id)->decrement('remaining_quantity', $taken);
            $cost += $taken * $entry->unit_cost_cents;
            $allocations[] = ['stock_entry_id' => $entry->id, 'quantity' => $taken, 'unit_cost_cents' => $entry->unit_cost_cents];
            $remaining -= $taken;
            if ($remaining === 0) {
                break;
            }
        }
        if ($remaining !== 0) {
            throw ValidationException::withMessages(['quantity' => 'O histórico de entradas não corresponde ao estoque.']);
        }

        return ['cost_cents' => $cost, 'allocations' => $allocations];
    }
}
