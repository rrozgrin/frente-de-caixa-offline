<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStockLossRequest;
use App\Models\Product;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StockLossController extends Controller
{
    public function create(Product $product): View
    {
        $losses = DB::table('stock_losses')->leftJoin('stock_loss_corrections', 'stock_loss_corrections.stock_loss_id', '=', 'stock_losses.id')
            ->where('stock_losses.product_id', $product->id)->select('stock_losses.*', 'stock_loss_corrections.created_at as corrected_at')
            ->orderByDesc('stock_losses.id')->simplePaginate(20);

        return view('products.stock-loss', compact('product', 'losses'));
    }

    public function correct(Request $request, Product $product, int $loss): RedirectResponse
    {
        $request->validate(['confirm' => ['accepted']]);
        DB::transaction(function () use ($product, $loss): void {
            $locked = DB::table('stock_losses')->where('id', $loss)->where('product_id', $product->id)->update(['updated_at' => now()]);
            abort_unless($locked, 404);
            if (DB::table('stock_loss_corrections')->where('stock_loss_id', $loss)->exists()) {
                throw ValidationException::withMessages(['loss' => 'Esta perda já foi corrigida.']);
            }
            $record = DB::table('stock_losses')->where('id', $loss)->first();
            $allocations = DB::table('stock_loss_allocations')->where('stock_loss_id', $loss)->get();
            if ($allocations->sum('quantity') !== $record->quantity || $allocations->isEmpty()) {
                throw ValidationException::withMessages(['loss' => 'Não foi possível conferir as entradas usadas nesta perda.']);
            }
            foreach ($allocations as $allocation) {
                $updated = DB::table('stock_entries')->where('id', $allocation->stock_entry_id)->where('product_id', $product->id)
                    ->whereRaw('remaining_quantity + ? <= quantity', [$allocation->quantity])->increment('remaining_quantity', $allocation->quantity);
                if ($updated !== 1) {
                    throw ValidationException::withMessages(['loss' => 'Não foi possível devolver as unidades às entradas de estoque.']);
                }
            }
            DB::table('products')->where('id', $product->id)->increment('stock_quantity', $record->quantity);
            DB::table('stock_loss_corrections')->insert(['stock_loss_id' => $loss, 'created_at' => now(), 'updated_at' => now()]);
        });

        return redirect()->route('stock-losses.create', $product)->with('status', 'Perda corrigida e estoque devolvido.');
    }

    public function store(StoreStockLossRequest $request, Product $product, StockService $stock): RedirectResponse
    {
        $data = $request->validated();
        DB::transaction(function () use ($stock, $product, $data): void {
            $result = $stock->consume($product, (int) $data['quantity']);
            $current = Product::query()->findOrFail($product->id);
            $lossId = DB::table('stock_losses')->insertGetId([
                'product_id' => $current->id,
                'product_name' => $current->name,
                'quantity' => (int) $data['quantity'],
                'reason' => $data['reason'],
                'unit_sale_price_cents' => $current->price_cents,
                'cost_cents' => $result['cost_cents'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            foreach ($result['allocations'] as $allocation) {
                DB::table('stock_loss_allocations')->insert(['stock_loss_id' => $lossId] + $allocation);
            }
        });

        return redirect()->route('products.index')->with('status', 'Perda registrada e estoque atualizado.');
    }
}
