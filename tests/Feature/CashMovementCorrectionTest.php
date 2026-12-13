<?php

namespace Tests\Feature;

use App\Models\Expense;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CashMovementCorrectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_correction_reverses_a_movement_only_once(): void
    {
        $this->post(route('cash-sessions.store'), ['amount' => '50']);
        $session = DB::table('cash_sessions')->first();
        $this->post(route('cash-sessions.movements.store', $session->id), ['operation_key' => 'e30329b0-bbd5-4ede-8a28-27708f19f4bf', 'type' => 'withdrawal', 'movement_amount' => '10', 'description' => 'Erro']);
        $movement = DB::table('cash_movements')->first();
        $url = route('cash-sessions.movements.reverse', [$session->id, $movement->id]);
        $this->post($url)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('cash_movements', ['cash_session_id' => $session->id, 'type' => 'deposit', 'amount_cents' => 1000]);
        $this->get(route('cash-sessions.index'))->assertSee('Dinheiro esperado: R$ 50,00')->assertSee('Corrigida pela movimentação');
        $this->post($url)->assertSessionHasErrors('movement');
        $this->assertDatabaseCount('cash_movements', 2);
        $expense = Expense::factory()->create(['amount_cents' => 1000]);
        $this->post(route('expenses.settle', $expense), ['payment_method' => 'cash', 'paid_on' => '2026-06-01', 'linked_movement' => $movement->id])->assertSessionHasErrors('linked_movement');
    }

    public function test_correction_of_closed_cash_session_is_recorded_in_current_session(): void
    {
        $this->post(route('cash-sessions.store'), ['amount' => '50']);
        $old = DB::table('cash_sessions')->first();
        $this->post(route('cash-sessions.movements.store', $old->id), ['operation_key' => 'e30329b0-bbd5-4ede-8a28-27708f19f4bf', 'type' => 'withdrawal', 'movement_amount' => '10', 'description' => 'Erro']);
        $movement = DB::table('cash_movements')->first();
        $this->post(route('cash-sessions.close', $old->id), ['amount' => '40']);
        $this->post(route('cash-sessions.store'), ['amount' => '40']);
        $current = DB::table('cash_sessions')->where('status', 'open')->first();
        $this->post(route('cash-sessions.movements.reverse', [$current->id, $movement->id]))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('cash_sessions', ['id' => $old->id, 'expected_cash_cents' => 4000]);
        $this->get(route('cash-sessions.index'))->assertSee('Dinheiro esperado: R$ 50,00');
    }

    public function test_expense_linked_withdrawal_cannot_be_corrected_separately(): void
    {
        $expense = Expense::factory()->create(['amount_cents' => 1000]);
        $this->post(route('cash-sessions.store'), ['amount' => '50']);
        $session = DB::table('cash_sessions')->first();
        $this->post(route('expenses.settle', $expense), ['payment_method' => 'cash', 'paid_on' => '2026-06-01', 'register_cash_movement' => '1']);
        $movement = DB::table('cash_movements')->first();
        $this->post(route('cash-sessions.movements.reverse', [$session->id, $movement->id]))->assertSessionHasErrors('movement');
        $this->assertDatabaseCount('cash_movements', 1);
    }
}
