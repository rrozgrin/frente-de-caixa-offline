<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStockLossRequest;
use App\Models\Product;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StockLossController extends Controller
{
    public function create(Product $product): View
    {
        $losses = DB::table('stock_losses')->where('product_id', $product->id)->orderByDesc('id')->simplePaginate(20);

        return view('products.stock-loss', compact('product', 'losses'));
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
