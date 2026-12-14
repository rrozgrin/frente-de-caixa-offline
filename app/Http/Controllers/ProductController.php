<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate(['search' => ['nullable', 'string', 'max:255']]);
        $search = trim($validated['search'] ?? '');
        $query = Product::query()->addSelect([
            'next_cost_cents' => DB::table('stock_entries')->select('unit_cost_cents')
                ->whereColumn('product_id', 'products.id')->where('remaining_quantity', '>', 0)->orderBy('id')->limit(1),
            'last_cost_cents' => DB::table('stock_entries')->select('unit_cost_cents')
                ->whereColumn('product_id', 'products.id')->orderByDesc('id')->limit(1),
        ]);

        if ($search !== '') {
            $pattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
            $query->where(function ($query) use ($pattern): void {
                $query->whereRaw("name LIKE ? ESCAPE '\\'", [$pattern])
                    ->orWhereRaw("internal_code LIKE ? ESCAPE '\\'", [$pattern])
                    ->orWhereRaw("barcode LIKE ? ESCAPE '\\'", [$pattern]);
            });
        }

        $products = $query->orderBy('display_order')->orderBy('name')->get();
        foreach ($products as $product) {
            $product->cost_cents = $product->next_cost_cents ?? $product->last_cost_cents;
            $product->profit_cents = $product->cost_cents === null ? null : $product->price_cents - $product->cost_cents;
            $product->profit_percentage = $product->profit_cents === null || $product->price_cents === 0
                ? null : $product->profit_cents * 100 / $product->price_cents;
        }

        return view('products.index', compact('products', 'search'));
    }

    public function create(): View
    {
        return view('products.form', ['product' => new Product]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        Product::create($request->productData());

        return redirect()->route('products.index')->with('status', 'Produto cadastrado.');
    }

    public function edit(Product $product): View
    {
        return view('products.form', compact('product'));
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $product->update($request->productData());

        return redirect()->route('products.index')->with('status', 'Produto atualizado.');
    }
}
