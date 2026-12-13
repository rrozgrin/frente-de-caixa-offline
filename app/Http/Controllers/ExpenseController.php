<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExpenseRequest;
use App\Http\Requests\SettleExpenseRequest;
use App\Models\Expense;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(): View
    {
        $expenses = Expense::query()->leftJoin('expense_payments', function (JoinClause $join): void {
            $join->on('expense_payments.expense_id', '=', 'expenses.id')->whereNull('expense_payments.voided_at');
        })
            ->select('expenses.*', 'expense_payments.paid_on', 'expense_payments.payment_method_name')
            ->orderByDesc('expenses.expense_date')->orderByDesc('expenses.id')->simplePaginate(20);

        return view('expenses.index', compact('expenses'));
    }

    public function create(): View
    {
        return view('expenses.form', ['expense' => new Expense]);
    }

    public function store(ExpenseRequest $request): RedirectResponse
    {
        Expense::create($request->expenseData());

        return redirect()->route('expenses.index')->with('status', 'Despesa registrada.');
    }

    public function edit(Expense $expense): View
    {
        $payment = DB::table('expense_payments')->where('expense_id', $expense->id)->whereNull('voided_at')->first();
        $voidedPayments = DB::table('expense_payments')->where('expense_id', $expense->id)->whereNotNull('voided_at')->orderByDesc('id')->get();
        $methods = DB::table('payment_methods')->orderBy('id')->get();
        $cashSession = DB::table('cash_sessions')->where('status', 'open')->first();
        $availableMovements = DB::table('cash_movements')->leftJoin('expense_payments', 'expense_payments.cash_movement_id', '=', 'cash_movements.id')
            ->leftJoin('cash_movement_reversals as reversed', 'reversed.original_movement_id', '=', 'cash_movements.id')
            ->leftJoin('cash_movement_reversals as reversal', 'reversal.reversal_movement_id', '=', 'cash_movements.id')
            ->where('cash_movements.type', 'withdrawal')->where('cash_movements.amount_cents', $expense->amount_cents)
            ->whereNull('expense_payments.id')->whereNull('reversed.id')->whereNull('reversal.id')->select('cash_movements.*')->orderByDesc('cash_movements.id')->get();

        return view('expenses.form', compact('expense', 'payment', 'voidedPayments', 'methods', 'cashSession', 'availableMovements'));
    }

    public function update(ExpenseRequest $request, Expense $expense): RedirectResponse
    {
        DB::transaction(function () use ($request, $expense): void {
            DB::table('expenses')->where('id', $expense->id)->update(['updated_at' => now()]);
            $data = $request->expenseData();
            $payment = DB::table('expense_payments')->where('expense_id', $expense->id)->whereNull('voided_at')->first();
            if ($payment) {
                DB::table('expense_payments')->where('id', $payment->id)->update(['amount_cents' => $data['amount_cents'], 'updated_at' => now()]);
                if ($payment->cash_movement_id !== null) {
                    $movement = DB::table('cash_movements')->where('id', $payment->cash_movement_id)->first();
                    DB::table('cash_movements')->where('id', $movement->id)->update(['amount_cents' => $data['amount_cents'], 'updated_at' => now()]);
                    DB::table('cash_sessions')->where('id', $movement->cash_session_id)->where('status', 'closed')->increment('expected_cash_cents', $payment->amount_cents - $data['amount_cents']);
                }
            }
            $expense->update($data);
        });

        return redirect()->route('expenses.index')->with('status', 'Despesa atualizada.');
    }

    public function settle(SettleExpenseRequest $request, Expense $expense): RedirectResponse
    {
        DB::transaction(function () use ($request, $expense): void {
            DB::table('expenses')->where('id', $expense->id)->update(['updated_at' => now()]);
            if (DB::table('expense_payments')->where('expense_id', $expense->id)->whereNull('voided_at')->exists()) {
                throw ValidationException::withMessages(['payment' => 'Esta despesa já foi baixada.']);
            }
            $data = $request->validated();
            $expense = Expense::findOrFail($expense->id);
            $method = DB::table('payment_methods')->where('code', $data['payment_method'])->first();
            if (! $method) {
                throw ValidationException::withMessages(['payment_method' => 'Forma de pagamento indisponível.']);
            }
            $movementId = null;
            if ($request->boolean('register_cash_movement') && ! empty($data['linked_movement'])) {
                throw ValidationException::withMessages(['linked_movement' => 'Escolha uma retirada existente ou crie uma nova, não ambas.']);
            }
            if (! empty($data['linked_movement'])) {
                $movement = DB::table('cash_movements')->where('id', $data['linked_movement'])->where('type', 'withdrawal')->where('amount_cents', $expense->amount_cents)->first();
                if (! $movement || DB::table('expense_payments')->where('cash_movement_id', $data['linked_movement'])->exists()
                    || DB::table('cash_movement_reversals')->where('original_movement_id', $data['linked_movement'])->orWhere('reversal_movement_id', $data['linked_movement'])->exists()) {
                    throw ValidationException::withMessages(['linked_movement' => 'Retirada indisponível ou com valor diferente da despesa.']);
                }
                $movementId = $movement->id;
            }
            if ($request->boolean('register_cash_movement')) {
                $session = DB::table('cash_sessions')->where('status', 'open')->first();
                if (! $session) {
                    throw ValidationException::withMessages(['register_cash_movement' => 'Abra um caixa para registrar a retirada.']);
                }
                $movementId = DB::table('cash_movements')->insertGetId([
                    'cash_session_id' => $session->id, 'operation_key' => (string) Str::uuid(), 'type' => 'withdrawal',
                    'amount_cents' => $expense->amount_cents, 'description' => 'Despesa: '.Str::substr($expense->description, 0, 246),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            DB::table('expense_payments')->insert([
                'expense_id' => $expense->id, 'payment_method_id' => $method->id, 'payment_method_name' => $method->name,
                'paid_on' => $data['paid_on'], 'amount_cents' => $expense->amount_cents, 'cash_movement_id' => $movementId,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        });

        return redirect()->route('expenses.edit', $expense)->with('status', 'Pagamento registrado.');
    }

    public function undoSettlement(Request $request, Expense $expense, int $payment): RedirectResponse
    {
        $request->validate(['confirm' => ['accepted']]);
        DB::transaction(function () use ($expense, $payment): void {
            DB::table('expenses')->where('id', $expense->id)->update(['updated_at' => now()]);
            $current = DB::table('expense_payments')->where('id', $payment)->where('expense_id', $expense->id)->whereNull('voided_at')->first();
            if (! $current) {
                throw ValidationException::withMessages(['payment' => 'Esta baixa já foi desfeita ou não pertence à despesa.']);
            }
            if ($current->cash_movement_id !== null) {
                $movement = DB::table('cash_movements')->where('id', $current->cash_movement_id)->first();
                if (! $movement || $movement->type !== 'withdrawal') {
                    throw ValidationException::withMessages(['payment' => 'Não foi possível localizar a retirada vinculada.']);
                }
                DB::table('cash_sessions')->where('id', $movement->cash_session_id)->where('status', 'closed')
                    ->increment('expected_cash_cents', $movement->amount_cents);
            }
            DB::table('expense_payments')->where('id', $payment)->whereNull('voided_at')->update(['voided_at' => now(), 'updated_at' => now()]);
        });

        return redirect()->route('expenses.edit', $expense)->with('status', 'Baixa desfeita. A despesa voltou a ficar pendente.');
    }

    public function correctSettlement(SettleExpenseRequest $request, Expense $expense, int $payment): RedirectResponse
    {
        DB::transaction(function () use ($request, $expense, $payment): void {
            DB::table('expenses')->where('id', $expense->id)->update(['updated_at' => now()]);
            $current = DB::table('expense_payments')->where('id', $payment)->where('expense_id', $expense->id)->whereNull('voided_at')->first();
            if (! $current) {
                throw ValidationException::withMessages(['payment' => 'Esta baixa já foi desfeita ou não pertence à despesa.']);
            }
            $data = $request->validated();
            if ($current->cash_movement_id !== null && $data['payment_method'] !== 'cash') {
                throw ValidationException::withMessages(['payment_method' => 'Para mudar a forma de pagamento, desfaça a baixa vinculada ao caixa e registre outra.']);
            }
            $method = DB::table('payment_methods')->where('code', $data['payment_method'])->first();
            if (! $method) {
                throw ValidationException::withMessages(['payment_method' => 'Forma de pagamento indisponível.']);
            }
            DB::table('expense_payments')->where('id', $payment)->update([
                'payment_method_id' => $method->id, 'payment_method_name' => $method->name,
                'paid_on' => $data['paid_on'], 'updated_at' => now(),
            ]);
        });

        return redirect()->route('expenses.edit', $expense)->with('status', 'Dados da baixa corrigidos.');
    }

    public function restoreSettlement(Request $request, Expense $expense, int $payment): RedirectResponse
    {
        $request->validate(['confirm' => ['accepted']]);
        DB::transaction(function () use ($expense, $payment): void {
            DB::table('expenses')->where('id', $expense->id)->update(['updated_at' => now()]);
            if (DB::table('expense_payments')->where('expense_id', $expense->id)->whereNull('voided_at')->exists()) {
                throw ValidationException::withMessages(['payment' => 'A despesa já possui uma baixa ativa.']);
            }
            $previous = DB::table('expense_payments')->where('id', $payment)->where('expense_id', $expense->id)->whereNotNull('voided_at')->first();
            if (! $previous) {
                throw ValidationException::withMessages(['payment' => 'Baixa desfeita não encontrada.']);
            }
            $currentExpense = Expense::findOrFail($expense->id);
            if ($previous->cash_movement_id !== null) {
                $movement = DB::table('cash_movements')->where('id', $previous->cash_movement_id)->where('type', 'withdrawal')->first();
                if (! $movement) {
                    throw ValidationException::withMessages(['payment' => 'Não foi possível localizar a retirada vinculada.']);
                }
                DB::table('cash_movements')->where('id', $movement->id)->update(['amount_cents' => $currentExpense->amount_cents, 'updated_at' => now()]);
                DB::table('cash_sessions')->where('id', $movement->cash_session_id)->where('status', 'closed')
                    ->decrement('expected_cash_cents', $currentExpense->amount_cents);
            }
            DB::table('expense_payments')->where('id', $payment)->whereNotNull('voided_at')->update([
                'voided_at' => null, 'amount_cents' => $currentExpense->amount_cents, 'updated_at' => now(),
            ]);
        });

        return redirect()->route('expenses.edit', $expense)->with('status', 'Baixa restaurada.');
    }
}
