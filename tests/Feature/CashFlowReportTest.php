<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CashFlowReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_flow_uses_payment_dates_and_does_not_double_count_linked_withdrawals(): void
    {
        $this->travelTo(now()->setTimezone('UTC')->setDate(2026, 6, 2)->setTime(2, 30));
        $product = Product::factory()->create(['price_cents' => 1000]);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 2, 'unit_cost' => '4']);
        $this->post(route('cash-sessions.store'), ['amount' => '50']);
        $session = DB::table('cash_sessions')->first();
        foreach (['cash', 'pix'] as $method) {
            $this->post(route('cash-sessions.store'), ['amount' => '0']);
            $this->post(route('sales.store'));
            $sale = Sale::where('status', 'open')->firstOrFail();
            $this->putJson(route('sales.items.update', [$sale, $product]), ['quantity' => 1]);
            $this->post(route('sales.finalize', $sale), ['payment_method' => $method, 'received_amount' => '10'])->assertSessionHasNoErrors();
        }
        $url = route('cash-sessions.movements.store', $session->id);
        $this->post($url, ['operation_key' => 'e30329b0-bbd5-4ede-8a28-27708f19f4bf', 'type' => 'deposit', 'movement_amount' => '3', 'description' => 'Entrada']);
        $this->post($url, ['operation_key' => 'b3bd0c87-9002-4909-9624-e890a7e43e18', 'type' => 'withdrawal', 'movement_amount' => '1', 'description' => 'Retirada']);
        $expense = Expense::factory()->create(['amount_cents' => 200]);
        $this->post(route('expenses.settle', $expense), ['payment_method' => 'cash', 'paid_on' => '2026-06-01', 'register_cash_movement' => '1'])->assertSessionHasNoErrors();
        $other = Expense::factory()->create(['amount_cents' => 500]);
        $this->post(route('expenses.settle', $other), ['payment_method' => 'pix', 'paid_on' => '2026-06-01'])->assertSessionHasNoErrors();
        Expense::factory()->create(['amount_cents' => 9999]);

        $this->get(route('reports.cash-flow', ['start' => '2026-06-01', 'end' => '2026-06-01']))
            ->assertOk()->assertSee('Vendas em dinheiro: R$ 10,00')->assertSee('Recebimentos líquidos de PIX e cartões: R$ 10,00')
            ->assertSee('Entradas manuais não vinculadas a despesas: R$ 3,00')->assertSee('Despesas baixadas: R$ 7,00')
            ->assertSee('Retiradas manuais não vinculadas a despesas: R$ 1,00')->assertSee('Diferença das movimentações: R$ 15,00');
    }

    public function test_expense_linked_to_an_existing_withdrawal_is_counted_once(): void
    {
        $this->travelTo(now()->setTimezone('UTC')->setDate(2026, 6, 1)->setTime(15, 0));
        $this->post(route('cash-sessions.store'), ['amount' => '20']);
        $session = DB::table('cash_sessions')->first();
        $this->post(route('cash-sessions.movements.store', $session->id), ['operation_key' => 'e30329b0-bbd5-4ede-8a28-27708f19f4bf', 'type' => 'withdrawal', 'movement_amount' => '10', 'description' => 'Despesa']);
        $movement = DB::table('cash_movements')->first();
        $expense = Expense::factory()->create(['amount_cents' => 1000]);
        $this->post(route('expenses.settle', $expense), ['payment_method' => 'cash', 'paid_on' => '2026-06-01', 'linked_movement' => $movement->id])->assertSessionHasNoErrors();
        $this->get(route('reports.cash-flow', ['start' => '2026-06-01', 'end' => '2026-06-01']))
            ->assertSee('Despesas baixadas: R$ 10,00')->assertSee('Retiradas manuais não vinculadas a despesas: R$ 0,00')
            ->assertSee('Diferença das movimentações: - R$ 10,00');
    }
}
