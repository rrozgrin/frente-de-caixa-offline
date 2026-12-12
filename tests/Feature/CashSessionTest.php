<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CashSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_closing_cash_session_tracks_sales_and_cash_difference(): void
    {
        $product = Product::factory()->create(['price_cents' => 1000]);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 4, 'unit_cost' => '4']);
        $this->post(route('cash-sessions.store'), ['amount' => '50,00'])->assertSessionHas('status', 'Caixa aberto.');
        $session = DB::table('cash_sessions')->first();
        $this->post(route('cash-sessions.store'), ['amount' => '999'])->assertSessionHas('status', 'Já existe um caixa aberto.');
        $this->assertDatabaseCount('cash_sessions', 1);
        foreach (['cash', 'pix'] as $method) {
            $this->post(route('sales.store'));
            $sale = Sale::where('status', 'open')->firstOrFail();
            $this->putJson(route('sales.items.update', [$sale, $product]), ['quantity' => 1]);
            $this->post(route('sales.finalize', $sale), ['payment_method' => $method, 'received_amount' => '20'])->assertSessionHasNoErrors()->assertSessionHas('status', $method === 'cash' ? 'Venda finalizada. Troco: R$ 10,00.' : 'Venda finalizada.');
            $this->assertDatabaseHas('sales', ['id' => $sale->id, 'cash_session_id' => $session->id]);
        }
        $this->get(route('cash-sessions.index'))->assertSee('Dinheiro esperado: R$ 60,00')->assertSee('PIX');
        $this->post(route('cash-sessions.close', $session->id), ['amount' => '58,00'])->assertRedirect(route('cash-sessions.show', $session->id));
        $this->assertDatabaseHas('cash_sessions', ['id' => $session->id, 'status' => 'closed', 'expected_cash_cents' => 6000, 'counted_cash_cents' => 5800]);
        $this->get(route('cash-sessions.show', $session->id))->assertSee('Diferença (contado menos esperado): - R$ 2,00')->assertSee('PIX');
        $this->post(route('cash-sessions.close', $session->id), ['amount' => '100'])->assertSessionHasErrors('cash_session');
        $this->assertDatabaseHas('cash_sessions', ['id' => $session->id, 'counted_cash_cents' => 5800]);
    }

    public function test_sales_without_open_cash_session_are_not_assigned_retroactively(): void
    {
        $product = Product::factory()->create(['price_cents' => 1000]);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 1, 'unit_cost' => '4']);
        $this->get(route('sales.index'))->assertSee('Não há caixa aberto.');
        $this->post(route('sales.store'));
        $sale = Sale::firstOrFail();
        $this->putJson(route('sales.items.update', [$sale, $product]), ['quantity' => 1]);
        $this->post(route('sales.finalize', $sale), ['payment_method' => 'pix']);
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->assertDatabaseHas('sales', ['id' => $sale->id, 'cash_session_id' => null]);
        $this->get(route('cash-sessions.index'))->assertSee('Nenhuma venda finalizada neste caixa.');
    }

    public function test_invalid_cash_amount_is_rejected(): void
    {
        $this->post(route('cash-sessions.store'), ['amount' => '-1'])->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('cash_sessions', 0);
    }

    public function test_migration_preserves_existing_finalized_sales_and_open_sale_constraint(): void
    {
        $migration = require database_path('migrations/2026_12_12_185204_create_cash_sessions_table_and_link_sales.php');
        $migration->down();
        DB::table('sales')->insert([
            ['status' => 'finalized', 'total_cents' => 1000],
            ['status' => 'finalized', 'total_cents' => 2000],
        ]);
        $migration->up();
        $this->assertDatabaseCount('sales', 2);
        $this->post(route('sales.store'))->assertRedirect();
        $this->post(route('sales.store'))->assertRedirect();
        $this->assertSame(1, DB::table('sales')->where('status', 'open')->count());
    }
}
