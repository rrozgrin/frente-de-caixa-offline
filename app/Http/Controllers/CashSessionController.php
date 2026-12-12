<?php

namespace App\Http\Controllers;

use App\Http\Requests\CashAmountRequest;
use App\Http\Requests\StoreCashMovementRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CashSessionController extends Controller
{
    public function index(): View
    {
        $session = DB::table('cash_sessions')->where('status', 'open')->first();
        $history = DB::table('cash_sessions')->where('status', 'closed')->orderByDesc('id')->simplePaginate(20);
        $payments = $session ? $this->payments($session->id) : collect();
        $cashSales = $payments->where('code', 'cash')->sum('gross_cents');
        $movements = $session ? $this->movements($session->id) : collect();
        $expected = $session ? $session->opening_cash_cents + $cashSales + $this->movementBalance($movements) : 0;

        return view('cash-sessions.index', compact('session', 'history', 'payments', 'movements', 'expected'));
    }

    public function addMovement(StoreCashMovementRequest $request, int $id): RedirectResponse
    {
        DB::transaction(function () use ($request, $id): void {
            $locked = DB::table('cash_sessions')->where('id', $id)->where('status', 'open')->update(['updated_at' => now()]);
            if (! $locked) {
                throw ValidationException::withMessages(['cash_session' => 'O caixa já está fechado ou não existe.']);
            }
            $data = $request->validated();
            $existing = DB::table('cash_movements')->where('operation_key', $data['operation_key'])->first();
            if ($existing) {
                if ($existing->cash_session_id !== $id || $existing->type !== $data['type'] || $existing->amount_cents !== $request->amountCents() || $existing->description !== $data['description']) {
                    throw ValidationException::withMessages(['movement' => 'Esta operação já foi registrada com outros dados. Atualize a página.']);
                }

                return;
            }
            DB::affectingStatement('INSERT INTO cash_movements (cash_session_id, operation_key, type, amount_cents, description, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?) ON CONFLICT (operation_key) DO NOTHING', [$id, $data['operation_key'], $data['type'], $request->amountCents(), $data['description'], now(), now()]);
        });

        return redirect()->route('cash-sessions.index')->with('status', 'Movimentação registrada.');
    }

    public function store(CashAmountRequest $request): RedirectResponse
    {
        $now = now();
        $inserted = DB::affectingStatement("INSERT INTO cash_sessions (status, opening_cash_cents, opened_at, created_at, updated_at) VALUES ('open', ?, ?, ?, ?) ON CONFLICT (status) WHERE status = 'open' DO NOTHING", [$request->amountCents(), $now, $now, $now]);

        return redirect()->route('cash-sessions.index')->with('status', $inserted ? 'Caixa aberto.' : 'Já existe um caixa aberto.');
    }

    public function close(CashAmountRequest $request, int $id): RedirectResponse
    {
        DB::transaction(function () use ($request, $id): void {
            $locked = DB::table('cash_sessions')->where('id', $id)->where('status', 'open')->update(['updated_at' => now()]);
            if (! $locked) {
                throw ValidationException::withMessages(['cash_session' => 'O caixa já está fechado ou não existe.']);
            }
            $session = DB::table('cash_sessions')->where('id', $id)->first();
            $cashSales = $this->payments($id)->where('code', 'cash')->sum('gross_cents');
            DB::table('cash_sessions')->where('id', $id)->update([
                'status' => 'closed', 'expected_cash_cents' => $session->opening_cash_cents + $cashSales + $this->movementBalance($this->movements($id)),
                'counted_cash_cents' => $request->amountCents(), 'closed_at' => now(), 'updated_at' => now(),
            ]);
        });

        return redirect()->route('cash-sessions.show', $id)->with('status', 'Caixa fechado.');
    }

    public function show(int $id): View
    {
        $session = DB::table('cash_sessions')->where('id', $id)->where('status', 'closed')->first();
        abort_unless($session, 404);
        $payments = $this->payments($id);
        $movements = $this->movements($id);

        return view('cash-sessions.show', compact('session', 'payments', 'movements'));
    }

    private function movements(int $id): Collection
    {
        return DB::table('cash_movements')->where('cash_session_id', $id)->orderBy('id')->get();
    }

    private function movementBalance(Collection $movements): int
    {
        return (int) $movements->sum(fn ($movement) => $movement->type === 'deposit' ? $movement->amount_cents : -$movement->amount_cents);
    }

    private function payments(int $id): Collection
    {
        return DB::table('sale_payments')->join('sales', 'sales.id', '=', 'sale_payments.sale_id')
            ->join('payment_methods', 'payment_methods.id', '=', 'sale_payments.payment_method_id')
            ->where('sales.cash_session_id', $id)->where('sales.status', 'finalized')
            ->select('payment_methods.code', 'sale_payments.payment_method_name')
            ->selectRaw('SUM(sale_payments.amount_cents) AS gross_cents, SUM(sale_payments.fee_cents) AS fees_cents')
            ->groupBy('payment_methods.code', 'sale_payments.payment_method_name')->orderBy('sale_payments.payment_method_name')->get();
    }
}
