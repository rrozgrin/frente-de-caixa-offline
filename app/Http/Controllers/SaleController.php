<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSaleItemRequest;
use App\Models\Product;
use App\Models\Sale;
use App\Services\SaleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function index(): View
    {
        $sale = Sale::query()->where('status', 'open')->first();
        $items = $sale ? DB::table('sale_items')->where('sale_id', $sale->id)->get()->keyBy('product_id') : collect();
        $products = Product::query()->where(function ($query) use ($items): void {
            $query->where(fn ($query) => $query->where('active', true)->where('stock_quantity', '>', 0))
                ->orWhereIn('id', $items->keys());
        })->orderBy('display_order')->orderBy('name')->get();

        return view('sales.index', compact('sale', 'products', 'items'));
    }

    public function updateItem(UpdateSaleItemRequest $request, Sale $sale, Product $product, SaleService $sales): JsonResponse
    {
        return response()->json($sales->setItemQuantity($sale, $product, (int) $request->validated('quantity')));
    }

    public function store(SaleService $sales): RedirectResponse
    {
        $sales->open();

        return redirect()->route('sales.index');
    }

    public function cancel(Sale $sale, SaleService $sales): RedirectResponse
    {
        if (! $sales->cancel($sale)) {
            return redirect()->route('sales.index')->with('status', 'Esta venda já foi encerrada.');
        }

        return redirect()->route('sales.index')->with('status', 'Venda cancelada.');
    }
}
