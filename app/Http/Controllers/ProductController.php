<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate(['search' => ['nullable', 'string', 'max:255']]);
        $search = trim($validated['search'] ?? '');
        $query = Product::query();

        if ($search !== '') {
            $pattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
            $query->where(function ($query) use ($pattern): void {
                $query->whereRaw("name LIKE ? ESCAPE '\\'", [$pattern])
                    ->orWhereRaw("internal_code LIKE ? ESCAPE '\\'", [$pattern])
                    ->orWhereRaw("barcode LIKE ? ESCAPE '\\'", [$pattern]);
            });
        }

        return view('products.index', ['products' => $query->orderBy('display_order')->orderBy('name')->get(), 'search' => $search]);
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
