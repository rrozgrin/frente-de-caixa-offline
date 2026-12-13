<?php

namespace Tests\Feature;

use App\Models\Expense;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExpensePaymentCorrectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_undo_reverses_linked_cash_and_allows_another_payment(): void
    {
        $this->travelTo(now()->setTimezone('UTC')->setDate(2026, 6, 1)->setTime(15, 0));
        $expense = Expense::factory()->create(['amount_cents' => 1000]);
        $this->post(route('cash-sessions.store'), ['amount' => '50']);
        $session = DB::table('cash_sessions')->first();
        $this->post(route('expenses.settle', $expense), ['payment_method' => 'cash', 'paid_on' => '2026-06-01', 'register_cash_movement' => '1']);
        $payment = DB::table('expense_payments')->first();
        $undo = route('expenses.payments.undo', [$expense, $payment->id]);
        $this->post($undo, [])->assertSessionHasErrors('confirm');
        $this->post($undo, ['confirm' => '1'])->assertSessionHasNoErrors();
        $this->assertNotNull(DB::table('expense_payments')->where('id', $payment->id)->value('voided_at'));
        $this->get(route('cash-sessions.index'))->assertSee('Dinheiro esperado: R$ 50,00')->assertSee('Desconsiderada após desfazer');
        $this->get(route('reports.cash-flow', ['start' => '2026-06-01', 'end' => '2026-06-01']))->assertSee('Despesas baixadas: R$ 0,00')->assertSee('Diferença das movimentações: R$ 0,00');
        $this->get(route('reports.cash-movements', ['start' => '2026-06-01', 'end' => '2026-06-01']))->assertSee('Retiradas manuais: R$ 0,00');
        $this->post(route('expenses.settle', $expense), ['payment_method' => 'pix', 'paid_on' => '2026-06-02'])->assertSessionHasNoErrors();
        $this->post($undo, ['confirm' => '1'])->assertSessionHasErrors('payment');
        $this->assertDatabaseHas('expense_payments', ['expense_id' => $expense->id, 'payment_method_name' => 'PIX', 'voided_at' => null]);
        $this->assertDatabaseCount('expense_payments', 2);
        $this->get(route('expenses.index'))->assertSee('Paga em 02/06/2026 (PIX)');
        $this->assertDatabaseHas('cash_sessions', ['id' => $session->id, 'status' => 'open']);
    }

    public function test_undo_adjusts_closed_cash_without_changing_counted_value(): void
    {
        $expense = Expense::factory()->create(['amount_cents' => 1000]);
        $this->post(route('cash-sessions.store'), ['amount' => '50']);
        $session = DB::table('cash_sessions')->first();
        $this->post(route('expenses.settle', $expense), ['payment_method' => 'cash', 'paid_on' => '2026-06-01', 'register_cash_movement' => '1']);
        $payment = DB::table('expense_payments')->first();
        $this->post(route('cash-sessions.close', $session->id), ['amount' => '40']);
        $this->put(route('expenses.payments.correct', [$expense, $payment->id]), ['payment_method' => 'cash', 'paid_on' => '2026-06-03'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('expense_payments', ['id' => $payment->id, 'paid_on' => '2026-06-03']);
        $this->put(route('expenses.payments.correct', [$expense, $payment->id]), ['payment_method' => 'pix', 'paid_on' => '2026-06-03'])->assertSessionHasErrors('payment_method');
        $this->assertDatabaseHas('cash_sessions', ['id' => $session->id, 'expected_cash_cents' => 4000]);
        $this->post(route('expenses.payments.undo', [$expense, $payment->id]), ['confirm' => '1'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('cash_sessions', ['id' => $session->id, 'expected_cash_cents' => 5000, 'counted_cash_cents' => 4000]);
        $this->post(route('expenses.payments.undo', [$expense, $payment->id]), ['confirm' => '1'])->assertSessionHasErrors('payment');
        $this->assertDatabaseHas('cash_sessions', ['id' => $session->id, 'expected_cash_cents' => 5000]);
    }

    public function test_payment_date_and_method_can_be_corrected_without_changing_unrelated_expenses(): void
    {
        $expense = Expense::factory()->create();
        $other = Expense::factory()->create();
        $this->post(route('expenses.settle', $expense), ['payment_method' => 'pix', 'paid_on' => '2026-06-01']);
        $payment = DB::table('expense_payments')->first();
        $this->put(route('expenses.payments.correct', [$expense, $payment->id]), ['payment_method' => 'debit', 'paid_on' => '2026-06-03'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('expense_payments', ['id' => $payment->id, 'payment_method_name' => 'Cartão de débito', 'paid_on' => '2026-06-03']);
        $this->post(route('expenses.payments.undo', [$other, $payment->id]), ['confirm' => '1'])->assertSessionHasErrors('payment');
        $this->assertDatabaseHas('expense_payments', ['id' => $payment->id, 'voided_at' => null]);
    }

    public function test_undo_can_be_restored_using_same_cash_withdrawal(): void
    {
        $expense = Expense::factory()->create(['amount_cents' => 1000]);
        $this->post(route('cash-sessions.store'), ['amount' => '50']);
        $session = DB::table('cash_sessions')->first();
        $this->post(route('expenses.settle', $expense), ['payment_method' => 'cash', 'paid_on' => '2026-06-01', 'register_cash_movement' => '1']);
        $payment = DB::table('expense_payments')->first();
        $this->post(route('cash-sessions.close', $session->id), ['amount' => '40']);
        $this->post(route('expenses.payments.undo', [$expense, $payment->id]), ['confirm' => '1']);
        $this->put(route('expenses.update', $expense), ['description' => 'Luz corrigida', 'amount' => '12', 'expense_date' => '2026-06-01']);
        $this->post(route('expenses.payments.restore', [$expense, $payment->id]), ['confirm' => '1'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('expense_payments', ['id' => $payment->id, 'voided_at' => null, 'amount_cents' => 1200]);
        $this->assertDatabaseHas('cash_movements', ['id' => $payment->cash_movement_id, 'amount_cents' => 1200]);
        $this->assertDatabaseHas('cash_sessions', ['id' => $session->id, 'expected_cash_cents' => 3800]);
        $this->assertDatabaseCount('cash_movements', 1);
        $this->post(route('expenses.payments.restore', [$expense, $payment->id]), ['confirm' => '1'])->assertSessionHasErrors('payment');
    }
}
