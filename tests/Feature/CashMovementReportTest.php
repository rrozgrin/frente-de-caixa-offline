<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class CashMovementReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_uses_local_dates_and_separates_cash_sales_and_manual_movements(): void
    {
        $this->travelTo(now()->setTimezone('UTC')->setDate(2026, 6, 2)->setTime(2, 30));
        $product = Product::factory()->create(['price_cents' => 1000]);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 4, 'unit_cost' => '4']);
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $sale = Sale::where('status', 'open')->firstOrFail();
        $this->putJson(route('sales.items.update', [$sale, $product]), ['quantity' => 1]);
        $this->post(route('sales.finalize', $sale), ['payment_method' => 'cash', 'received_amount' => '20'])->assertSessionHasNoErrors();
        $this->post(route('cash-sessions.store'), ['amount' => '50']);
        $session = DB::table('cash_sessions')->first();
        $url = route('cash-sessions.movements.store', $session->id);
        $this->post($url, ['operation_key' => 'e30329b0-bbd5-4ede-8a28-27708f19f4bf', 'type' => 'deposit', 'movement_amount' => '3', 'description' => 'Troco adicional']);
        $this->post($url, ['operation_key' => 'b3bd0c87-9002-4909-9624-e890a7e43e18', 'type' => 'withdrawal', 'movement_amount' => '5', 'description' => 'Retirada']);
        $this->get(route('reports.cash-movements', ['start' => '2026-06-01', 'end' => '2026-06-01']))
            ->assertOk()->assertSee('Vendas em dinheiro: R$ 10,00')->assertSee('Entradas manuais: R$ 3,00')
            ->assertSee('Retiradas manuais: R$ 5,00')->assertSee('Diferença das movimentações do período: R$ 8,00')
            ->assertSee('Caixa nº '.$session->id)->assertSee('Troco adicional')->assertSee('Retirada');
        $this->get(route('reports.cash-movements', ['start' => '2026-06-02', 'end' => '2026-06-02']))
            ->assertOk()->assertSee('Nenhuma movimentação encontrada.')->assertDontSee('Troco adicional');
    }

    public function test_invalid_dates_are_rejected(): void
    {
        $this->get(route('reports.cash-movements', ['start' => '2026-06-02', 'end' => '2026-06-01']))->assertSessionHasErrors('end');
    }

    public function test_totals_cover_all_pages(): void
    {
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $id = DB::table('cash_sessions')->value('id');
        for ($i = 0; $i < 31; $i++) {
            DB::table('cash_movements')->insert([
                'cash_session_id' => $id, 'operation_key' => (string) Str::uuid(),
                'type' => 'deposit', 'amount_cents' => 100, 'description' => 'Entrada '.$i,
                'created_at' => '2026-06-01 15:00:00', 'updated_at' => '2026-06-01 15:00:00',
            ]);
        }
        $this->get(route('reports.cash-movements', ['start' => '2026-06-01', 'end' => '2026-06-01']))
            ->assertOk()->assertSee('Entradas manuais: R$ 31,00')->assertSee('Próxima');
        $this->get(route('reports.cash-movements', ['start' => '2026-06-01', 'end' => '2026-06-01', 'page' => 2]))
            ->assertOk()->assertSee('Entradas manuais: R$ 31,00')->assertSee('Anterior');
    }
}
