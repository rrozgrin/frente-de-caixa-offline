<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FinancialReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_calculates_recorded_sales_costs_fees_losses_and_expenses(): void
    {
        $this->travelTo(now()->setTimezone('UTC')->setDate(2026, 6, 2)->setTime(2, 30));
        $product = Product::factory()->create(['price_cents' => 1000]);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 4, 'unit_cost' => '4']);
        DB::table('payment_methods')->where('code', 'pix')->update(['fee_basis_points' => 250]);
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $sale = Sale::firstOrFail();
        $this->putJson(route('sales.items.update', [$sale, $product]), ['quantity' => 2]);
        $this->post(route('sales.finalize', $sale), ['payment_method' => 'pix'])->assertSessionHasNoErrors();
        $this->post(route('stock-losses.store', $product), ['quantity' => 1, 'reason' => 'Perda'])->assertSessionHasNoErrors();
        $this->post(route('expenses.store'), ['description' => 'Luz', 'amount' => '3,00', 'expense_date' => '2026-06-01'])->assertSessionHasNoErrors();
        $this->post(route('expenses.store'), ['description' => 'Outro mês', 'amount' => '100,00', 'expense_date' => '2026-06-02']);

        $this->get(route('reports.financial', ['start' => '2026-06-01', 'end' => '2026-06-01']))
            ->assertOk()->assertSee('Vendas finalizadas: R$ 20,00')->assertSee('Custo dos produtos vendidos: R$ 8,00')
            ->assertSee('Taxas de pagamento: R$ 0,50')->assertSee('Custo das perdas: R$ 4,00')
            ->assertSee('Despesas gerais: R$ 3,00')->assertSee('Resultado estimado: R$ 4,50')
            ->assertSee('Receita potencial não realizada pelas perdas: R$ 10,00')
            ->assertSee('PIX')->assertSee('Valor registrado: R$ 20,00')->assertSee('Taxas: R$ 0,50')->assertSee('Líquido após taxas: R$ 19,50');
    }

    public function test_invalid_dates_are_rejected_and_empty_results_show_zero(): void
    {
        $this->get(route('reports.financial', ['start' => '2026-07-02', 'end' => '2026-07-01']))->assertSessionHasErrors('end');
        $this->get(route('reports.financial', ['start' => '2026-07-01']))->assertSessionHasErrors('end');
        $this->get(route('reports.financial', ['start' => '2026-07-01', 'end' => '2026-07-02']))->assertOk()->assertSee('Resultado estimado: R$ 0,00');
    }

    public function test_canceled_sales_do_not_count_and_negative_result_is_shown(): void
    {
        DB::table('sales')->insert(['status' => 'canceled', 'total_cents' => 5000, 'canceled_at' => '2026-06-01 15:00:00', 'created_at' => '2026-06-01 15:00:00', 'updated_at' => '2026-06-01 15:00:00']);
        $this->post(route('expenses.store'), ['description' => 'Luz', 'amount' => '3,00', 'expense_date' => '2026-06-01']);

        $this->get(route('reports.financial', ['start' => '2026-06-01', 'end' => '2026-06-01']))
            ->assertOk()->assertSee('Vendas finalizadas: R$ 0,00')->assertSee('Resultado estimado: - R$ 3,00');
    }

    public function test_payment_totals_use_recorded_fees_and_exclude_other_periods(): void
    {
        $this->travelTo(now()->setTimezone('UTC')->setDate(2026, 6, 1)->setTime(15, 0));
        $product = Product::factory()->create(['price_cents' => 1000]);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 4, 'unit_cost' => '4']);
        foreach ([250, 500] as $fee) {
            DB::table('payment_methods')->where('code', 'credit')->update(['fee_basis_points' => $fee]);
            $this->post(route('cash-sessions.store'), ['amount' => '0']);
            $this->post(route('sales.store'));
            $sale = Sale::where('status', 'open')->firstOrFail();
            $this->putJson(route('sales.items.update', [$sale, $product]), ['quantity' => 1]);
            $this->post(route('sales.finalize', $sale), ['payment_method' => 'credit'])->assertSessionHasNoErrors();
        }
        $this->travel(1)->day();
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $sale = Sale::where('status', 'open')->firstOrFail();
        $this->putJson(route('sales.items.update', [$sale, $product]), ['quantity' => 1]);
        $this->post(route('sales.finalize', $sale), ['payment_method' => 'cash', 'received_amount' => '20']);

        $this->get(route('reports.financial', ['start' => '2026-06-01', 'end' => '2026-06-01']))
            ->assertOk()->assertSee('Cartão de crédito')->assertSee('Valor registrado: R$ 20,00')
            ->assertSee('Taxas: R$ 0,75')->assertSee('Líquido após taxas: R$ 19,25')->assertDontSee('Dinheiro');
        $this->get(route('reports.financial', ['start' => '2026-06-02', 'end' => '2026-06-02']))
            ->assertOk()->assertSee('Dinheiro')->assertSee('Valor registrado: R$ 10,00')->assertDontSee('Cartão de crédito');
    }
}
