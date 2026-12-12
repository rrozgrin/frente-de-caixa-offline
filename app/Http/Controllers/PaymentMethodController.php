<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePaymentFeesRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PaymentMethodController extends Controller
{
    public function index(): View
    {
        return view('payment-methods.index', ['methods' => DB::table('payment_methods')->orderBy('id')->get()]);
    }

    public function update(UpdatePaymentFeesRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            foreach ($request->validated('fees') as $code => $rate) {
                $parts = explode('.', str_replace(',', '.', $rate));
                $basisPoints = (int) $parts[0] * 100 + (int) str_pad($parts[1] ?? '', 2, '0');
                DB::table('payment_methods')->where('code', $code)->update(['fee_basis_points' => $basisPoints, 'updated_at' => now()]);
            }
        });

        return redirect()->route('payment-methods.index')->with('status', 'Taxas atualizadas.');
    }
}
