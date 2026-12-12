<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleService
{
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
}
