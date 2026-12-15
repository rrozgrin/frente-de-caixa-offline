<?php

namespace App\Http\Controllers;

use App\Http\Requests\FinalizeSaleRequest;
use App\Http\Requests\UpdateSaleItemRequest;
use App\Models\Product;
use App\Models\Sale;
use App\Services\SaleService;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function index(SaleService $sales): View
    {
        [$cashSession, $sale] = DB::transaction(function () use ($sales): array {
            $cashSession = DB::table('cash_sessions')->where('status', 'open')->first();

            return [$cashSession, $cashSession ? $sales->open() : null];
        });
        $items = $sale ? DB::table('sale_items')->where('sale_id', $sale->id)->get()->keyBy('product_id') : collect();
        $products = Product::query()->where(function ($query) use ($items): void {
            $query->where(fn ($query) => $query->where('active', true)->where('stock_quantity', '>', 0))
                ->orWhereIn('id', $items->keys());
        })->orderBy('display_order')->orderBy('name')->get();

        $paymentMethods = DB::table('payment_methods')->orderBy('id')->get();

        return view('sales.index', compact('sale', 'products', 'items', 'paymentMethods', 'cashSession'));
    }

    public function finalize(FinalizeSaleRequest $request, Sale $sale, SaleService $sales, StockService $stock): RedirectResponse
    {
        $data = $request->validated();
        $payments = [];
        foreach ($data['payments'] as $payment) {
            $payments[] = [
                'payment_method' => $payment['payment_method'],
                'amount_cents' => $this->moneyToCents($payment['amount'] ?? null),
                'received_cents' => $payment['payment_method'] === 'cash' ? $this->moneyToCents($payment['received_amount'] ?? null) : null,
            ];
        }
        $result = $sales->finalize($sale, $payments, $stock, $data['sale_date'] ?? null);
        $message = 'Venda finalizada.';
        if ($result['change_cents'] !== null) {
            $change = $result['change_cents'];
            $message .= ' Troco: R$ '.number_format(intdiv($change, 100), 0, ',', '.').','.str_pad((string) ($change % 100), 2, '0', STR_PAD_LEFT).'.';
        }

        return redirect()->route('sales.index')->with('status', $message);
    }

    private function moneyToCents(?string $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        $parts = explode('.', str_replace(',', '.', $value));

        return (int) $parts[0] * 100 + (int) str_pad($parts[1] ?? '', 2, '0');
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

    public function clear(Sale $sale, SaleService $sales): RedirectResponse
    {
        if (! $sales->clear($sale)) {
            return redirect()->route('sales.index')->withErrors(['sale' => 'Esta venda já foi encerrada e não pode ser limpa.']);
        }

        return redirect()->route('sales.index')->with('status', 'Venda limpa. Você pode começar novamente.');
    }

    public function cancel(Sale $sale, SaleService $sales): RedirectResponse
    {
        if (! $sales->cancel($sale)) {
            return redirect()->route('sales.index')->with('status', 'Esta venda já foi encerrada.');
        }

        return redirect()->route('sales.index')->with('status', 'Venda cancelada.');
    }
}
