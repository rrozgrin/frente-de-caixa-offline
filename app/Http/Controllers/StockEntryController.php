<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStockEntryRequest;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StockEntryController extends Controller
{
    public function edit(Product $product, int $entry): View
    {
        $stockEntry = DB::table('stock_entries')->where('product_id', $product->id)->where('id', $entry)->first();
        abort_unless($stockEntry, 404);

        return view('products.stock-entry-edit', compact('product', 'stockEntry'));
    }

    public function update(StoreStockEntryRequest $request, Product $product, int $entry): RedirectResponse
    {
        $data = $request->validated();
        $parts = explode('.', str_replace(',', '.', $data['unit_cost']));
        $cost = (int) $parts[0] * 100 + (int) str_pad($parts[1] ?? '', 2, '0');

        DB::transaction(function () use ($product, $entry, $data, $cost): void {
            $locked = DB::table('stock_entries')->where('product_id', $product->id)->where('id', $entry)->update(['updated_at' => now()]);
            abort_unless($locked, 404);
            $current = DB::table('stock_entries')->where('id', $entry)->first();
            $used = $current->quantity - $current->remaining_quantity;
            $quantity = (int) $data['quantity'];
            if ($used < 0 || $quantity < $used) {
                throw ValidationException::withMessages(['quantity' => 'A quantidade não pode ser menor que as unidades já utilizadas desta entrada.']);
            }
            $difference = $quantity - $current->quantity;
            $products = DB::table('products')->where('id', $product->id);
            if ($difference < 0 && $products->where('stock_quantity', '>=', -$difference)->decrement('stock_quantity', -$difference) !== 1) {
                throw ValidationException::withMessages(['quantity' => 'O saldo atual não permite essa redução.']);
            }
            if ($difference > 0) {
                $products->increment('stock_quantity', $difference);
            }
            DB::table('stock_entries')->where('id', $entry)->update([
                'origin' => $data['origin'], 'quantity' => $quantity,
                'remaining_quantity' => $current->remaining_quantity + $difference,
                'unit_cost_cents' => $cost, 'updated_at' => now(),
            ]);
        });

        return redirect()->route('stock-entries.index', $product)->with('status', 'Entrada atualizada.');
    }

    public function index(Product $product): View
    {
        $entries = DB::table('stock_entries')
            ->where('product_id', $product->id)
            ->orderByDesc('id')
            ->simplePaginate(20);

        return view('products.stock-history', compact('product', 'entries'));
    }

    public function create(Product $product): View
    {
        return view('products.stock-entry', compact('product'));
    }

    public function store(StoreStockEntryRequest $request, Product $product): RedirectResponse
    {
        $data = $request->validated();
        $parts = explode('.', str_replace(',', '.', $data['unit_cost']));
        $cost = (int) $parts[0] * 100 + (int) str_pad($parts[1] ?? '', 2, '0');

        DB::transaction(function () use ($product, $data, $cost): void {
            $product->increment('stock_quantity', (int) $data['quantity']);
            DB::table('stock_entries')->insert([
                'product_id' => $product->id,
                'origin' => $data['origin'],
                'quantity' => (int) $data['quantity'],
                'remaining_quantity' => (int) $data['quantity'],
                'unit_cost_cents' => $cost,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        $total = $cost * (int) $data['quantity'];
        $formattedTotal = number_format(intdiv($total, 100), 0, ',', '.').','.str_pad((string) ($total % 100), 2, '0', STR_PAD_LEFT);

        return redirect()->route('products.index')->with('status', 'Entrada registrada. Custo total: R$ '.$formattedTotal.'.');
    }
}
