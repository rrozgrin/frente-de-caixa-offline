<?php

namespace App\Http\Controllers;

use App\Http\Requests\FinancialReportRequest;
use App\Http\Requests\PreviewSaleAdjustmentRequest;
use App\Services\SaleAdjustmentService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SaleAdjustmentController extends Controller
{
    public function index(FinancialReportRequest $request, SaleAdjustmentService $service): View
    {
        $today = CarbonImmutable::now(config('app.report_timezone'));
        $start = $request->validated('start') ?? $today->startOfMonth()->toDateString();
        $end = $request->validated('end') ?? $today->toDateString();
        $rows = $service->rows($start, $end);
        $products = collect($rows['items'])->groupBy('product_id');
        $payments = collect($rows['payments'])->groupBy('payment_method_id');

        return view('sales.adjustments', compact('start', 'end', 'products', 'payments'));
    }

    public function preview(PreviewSaleAdjustmentRequest $request, SaleAdjustmentService $service): View
    {
        $preview = $service->preview($request->validated());
        $token = (string) Str::uuid();
        $request->session()->put('sale_adjustment_preview.'.$token, $preview);

        return view('sales.adjustments-preview', compact('preview', 'token'));
    }

    public function apply(Request $request, SaleAdjustmentService $service): RedirectResponse
    {
        $token = $request->validate(['token' => ['required', 'uuid']])['token'];
        $preview = $request->session()->pull('sale_adjustment_preview.'.$token);
        if (! is_array($preview)) {
            return redirect()->route('sale-adjustments.index')->withErrors(['adjustments' => 'A prévia expirou. Consulte o período novamente.']);
        }
        try {
            $service->apply($preview);
        } catch (ValidationException $exception) {
            return redirect()->route('sale-adjustments.index', ['start' => $preview['start'], 'end' => $preview['end']])->withErrors($exception->errors());
        }

        return redirect()->route('sale-adjustments.index', ['start' => $preview['start'], 'end' => $preview['end']])
            ->with('status', 'Custos e taxas das vendas foram atualizados.');
    }
}
