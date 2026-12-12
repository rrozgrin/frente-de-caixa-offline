<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStockEntryRequest;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StockEntryController extends Controller
{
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
