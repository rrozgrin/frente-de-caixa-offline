<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReceiptTermsRequest;
use App\Http\Requests\SettleReceivableRequest;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReceivableController extends Controller
{
    public function index(): View
    {
        $query = DB::table('receivables')->join('sale_payments', 'sale_payments.id', '=', 'receivables.sale_payment_id')
            ->join('sales', 'sales.id', '=', 'sale_payments.sale_id')->where('sales.status', 'finalized');
        $pending = (int) (clone $query)->whereNull('receivables.received_on')->selectRaw('COALESCE(SUM(sale_payments.amount_cents - sale_payments.fee_cents), 0) AS total')->value('total');
        $receivables = $query->select('receivables.*', 'sale_payments.payment_method_name', 'sale_payments.amount_cents', 'sale_payments.fee_cents', 'sales.id AS sale_id')
            ->orderByRaw('receivables.received_on IS NOT NULL')->orderBy('receivables.due_on')->orderBy('receivables.id')->simplePaginate(20);
        $terms = DB::table('receipt_terms')->join('payment_methods', 'payment_methods.id', '=', 'receipt_terms.payment_method_id')
            ->select('receipt_terms.*', 'payment_methods.code', 'payment_methods.name')->orderBy('payment_methods.id')->get();

        return view('receivables.index', compact('receivables', 'terms', 'pending'));
    }

    public function updateTerms(ReceiptTermsRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            foreach ($request->validated('terms') as $code => $term) {
                $methodId = DB::table('payment_methods')->where('code', $code)->value('id');
                DB::table('receipt_terms')->where('payment_method_id', $methodId)->update(['days' => $term['days'], 'day_type' => $term['day_type'], 'updated_at' => now()]);
            }
        });

        return redirect()->route('receivables.index', ['tab' => 'prazos'])->with('status', 'Prazos atualizados para novas vendas.');
    }

    public function settle(SettleReceivableRequest $request, int $id): RedirectResponse
    {
        $updated = $this->activeReceivables()->where('id', $id)->whereNull('received_on')->update([
            'received_on' => $request->validated('received_on'), 'settlement_type' => 'manual', 'updated_at' => now(),
        ]);
        if (! $updated) {
            throw ValidationException::withMessages(['receivable' => 'Este recebimento já foi baixado ou não existe.']);
        }

        return redirect()->route('receivables.index')->with('status', 'Recebimento baixado manualmente.');
    }

    public function markPending(int $id): RedirectResponse
    {
        $updated = $this->activeReceivables()->where('id', $id)->whereNotNull('received_on')->update([
            'received_on' => null, 'settlement_type' => null, 'automatic_suspended' => true, 'updated_at' => now(),
        ]);
        if (! $updated) {
            throw ValidationException::withMessages(['receivable' => 'O recebimento já está pendente ou não existe.']);
        }

        return redirect()->route('receivables.index')->with('status', 'Recebimento marcado como pendente. A baixa automática está suspensa para ele.');
    }

    public function resumeAutomatic(int $id): RedirectResponse
    {
        $updated = $this->activeReceivables()->where('id', $id)->whereNull('received_on')->where('automatic_suspended', true)->update([
            'automatic_suspended' => false, 'updated_at' => now(),
        ]);
        if (! $updated) {
            throw ValidationException::withMessages(['receivable' => 'Não foi possível reativar a baixa automática.']);
        }

        return redirect()->route('receivables.index')->with('status', 'Baixa automática reativada. Recebimentos vencidos serão baixados ao atualizar a página.');
    }

    private function activeReceivables(): Builder
    {
        return DB::table('receivables')->whereExists(fn (Builder $query) => $query->selectRaw('1')->from('sale_payments')
            ->join('sales', 'sales.id', '=', 'sale_payments.sale_id')->whereColumn('sale_payments.id', 'receivables.sale_payment_id')
            ->where('sales.status', 'finalized'));
    }
}
