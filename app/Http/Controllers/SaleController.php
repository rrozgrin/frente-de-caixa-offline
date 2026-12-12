<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Services\SaleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function index(): View
    {
        return view('sales.index', ['sale' => Sale::query()->where('status', 'open')->first()]);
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
