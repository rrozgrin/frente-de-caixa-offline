<?php

namespace App\Http\Controllers;

use App\Http\Requests\CashAmountRequest;
use App\Http\Requests\StoreCashMovementRequest;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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

        $activeSession = $session;

        return view('cash-sessions.index', compact('session', 'activeSession', 'history', 'payments', 'movements', 'expected'));
    }

    public function reverseMovement(int $id, int $movementId): RedirectResponse
    {
        DB::transaction(function () use ($id, $movementId): void {
            $locked = DB::table('cash_sessions')->where('id', $id)->where('status', 'open')->update(['updated_at' => now()]);
            if (! $locked) {
                throw ValidationException::withMessages(['cash_session' => 'Abra um caixa para registrar a correção.']);
            }
            $movement = DB::table('cash_movements')->where('id', $movementId)->first();
            if (! $movement) {
                throw ValidationException::withMessages(['movement' => 'Movimentação não encontrada.']);
            }
            if (DB::table('expense_payments')->where('cash_movement_id', $movementId)->exists()) {
                throw ValidationException::withMessages(['movement' => 'Esta retirada está vinculada a uma despesa e não pode ser corrigida separadamente.']);
            }
            if (DB::table('cash_movement_reversals')->where('original_movement_id', $movementId)->exists()) {
                throw ValidationException::withMessages(['movement' => 'Esta movimentação já foi corrigida.']);
            }
            $reversalId = DB::table('cash_movements')->insertGetId([
                'cash_session_id' => $id, 'operation_key' => (string) Str::uuid(),
                'type' => $movement->type === 'deposit' ? 'withdrawal' : 'deposit',
                'amount_cents' => $movement->amount_cents, 'description' => 'Correção da movimentação nº '.$movement->id,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('cash_movement_reversals')->insert([
                'original_movement_id' => $movementId, 'reversal_movement_id' => $reversalId, 'created_at' => now(), 'updated_at' => now(),
            ]);
        });

        return redirect()->route('cash-sessions.index', ['tab' => 'movimentacoes'])->with('status', 'Correção registrada no caixa aberto.');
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

        return redirect()->route('cash-sessions.index', ['tab' => 'movimentacoes'])->with('status', 'Movimentação registrada.');
    }

    public function store(CashAmountRequest $request): RedirectResponse
    {
        $now = now();
        $inserted = DB::affectingStatement("INSERT INTO cash_sessions (status, opening_cash_cents, opened_at, created_at, updated_at) VALUES ('open', ?, ?, ?, ?) ON CONFLICT (status) WHERE status = 'open' DO NOTHING", [$request->amountCents(), $now, $now, $now]);

        $destination = $request->input('return_to') === 'sales' ? 'sales.index' : 'cash-sessions.index';

        return redirect()->route($destination)->with('status', $inserted ? 'Caixa aberto.' : 'Já existe um caixa aberto.');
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
        $activeSession = DB::table('cash_sessions')->where('status', 'open')->first();

        return view('cash-sessions.show', compact('session', 'activeSession', 'payments', 'movements'));
    }

    public function pdf(int $id): Response
    {
        $data = DB::transaction(function () use ($id): array {
            $session = DB::table('cash_sessions')->where('id', $id)->where('status', 'closed')->first();
            abort_unless($session, 404);

            return ['session' => $session, 'payments' => $this->payments($id), 'movements' => $this->movements($id)];
        });

        return Pdf::loadView('cash-sessions.pdf', $data)
            ->setPaper('a4')->download("fechamento-caixa-{$id}.pdf");
    }

    private function movements(int $id): Collection
    {
        return DB::table('cash_movements')
            ->leftJoin('cash_movement_reversals as reversed', 'reversed.original_movement_id', '=', 'cash_movements.id')
            ->leftJoin('cash_movement_reversals as reversal', 'reversal.reversal_movement_id', '=', 'cash_movements.id')
            ->leftJoin('expense_payments', 'expense_payments.cash_movement_id', '=', 'cash_movements.id')
            ->where('cash_movements.cash_session_id', $id)
            ->select('cash_movements.*', 'reversed.reversal_movement_id as reversed_by_id', 'reversal.original_movement_id as reverses_id', 'expense_payments.expense_id as linked_expense_id', 'expense_payments.voided_at as expense_voided_at')
            ->orderBy('cash_movements.id')->get();
    }

    private function movementBalance(Collection $movements): int
    {
        return (int) $movements->sum(fn ($movement) => $movement->expense_voided_at !== null ? 0 : ($movement->type === 'deposit' ? $movement->amount_cents : -$movement->amount_cents));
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
