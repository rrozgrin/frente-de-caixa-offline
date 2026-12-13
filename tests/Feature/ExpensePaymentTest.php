<?php

namespace Tests\Feature;

use App\Models\Expense;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExpensePaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_cash_payment_can_create_one_linked_withdrawal_and_be_corrected(): void
    {
        $expense = Expense::factory()->create(['description' => 'Luz', 'amount_cents' => 1000]);
        $this->post(route('cash-sessions.store'), ['amount' => '50']);
        $session = DB::table('cash_sessions')->first();
        $url = route('expenses.settle', $expense);
        $data = ['payment_method' => 'cash', 'paid_on' => '2026-06-01', 'register_cash_movement' => '1'];
        $this->post($url, $data)->assertRedirect(route('expenses.edit', $expense))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('expense_payments', ['expense_id' => $expense->id, 'amount_cents' => 1000, 'paid_on' => '2026-06-01']);
        $this->assertDatabaseHas('cash_movements', ['cash_session_id' => $session->id, 'type' => 'withdrawal', 'amount_cents' => 1000]);
        $this->post($url, $data)->assertSessionHasErrors('payment');
        $this->assertDatabaseCount('cash_movements', 1);
        $this->get(route('cash-sessions.index'))->assertSee('Dinheiro esperado: R$ 40,00');
        $this->post(route('cash-sessions.close', $session->id), ['amount' => '40']);
        $this->put(route('expenses.update', $expense), ['description' => 'Luz corrigida', 'notes' => '', 'amount' => '12', 'expense_date' => '2026-06-01'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('expense_payments', ['expense_id' => $expense->id, 'amount_cents' => 1200]);
        $this->assertDatabaseHas('cash_movements', ['cash_session_id' => $session->id, 'amount_cents' => 1200]);
        $this->assertDatabaseHas('cash_sessions', ['id' => $session->id, 'expected_cash_cents' => 3800, 'counted_cash_cents' => 4000]);
    }

    public function test_pix_payment_does_not_change_physical_cash_and_duplicate_is_rejected(): void
    {
        $expense = Expense::factory()->create();
        $url = route('expenses.settle', $expense);
        $data = ['payment_method' => 'pix', 'paid_on' => '2026-06-01'];
        $this->post($url, $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('expense_payments', ['expense_id' => $expense->id, 'payment_method_name' => 'PIX', 'cash_movement_id' => null]);
        $this->post($url, $data)->assertSessionHasErrors('payment');
        $this->assertDatabaseCount('cash_movements', 0);
    }

    public function test_cash_withdrawal_requires_an_open_cash_session(): void
    {
        $expense = Expense::factory()->create();
        $this->post(route('expenses.settle', $expense), ['payment_method' => 'cash', 'paid_on' => '2026-06-01', 'register_cash_movement' => '1'])->assertSessionHasErrors('register_cash_movement');
        $this->assertDatabaseCount('expense_payments', 0);
    }

    public function test_existing_withdrawal_can_be_linked_only_once(): void
    {
        $expense = Expense::factory()->create(['amount_cents' => 1000]);
        $this->post(route('cash-sessions.store'), ['amount' => '50']);
        $session = DB::table('cash_sessions')->first();
        $this->post(route('cash-sessions.movements.store', $session->id), ['operation_key' => 'e30329b0-bbd5-4ede-8a28-27708f19f4bf', 'type' => 'withdrawal', 'movement_amount' => '10', 'description' => 'Luz']);
        $movement = DB::table('cash_movements')->first();
        $this->post(route('expenses.settle', $expense), ['payment_method' => 'cash', 'paid_on' => '2026-06-01', 'linked_movement' => $movement->id])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('expense_payments', ['expense_id' => $expense->id, 'cash_movement_id' => $movement->id]);
        $this->assertDatabaseCount('cash_movements', 1);
        $other = Expense::factory()->create(['amount_cents' => 1000]);
        $this->post(route('expenses.settle', $other), ['payment_method' => 'cash', 'paid_on' => '2026-06-01', 'linked_movement' => $movement->id])->assertSessionHasErrors('linked_movement');
    }
}
