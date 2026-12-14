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

    public function test_cash_tabs_open_history_first_and_allow_navigation(): void
    {
        $this->get(route('cash-sessions.index'))->assertOk()
            ->assertSee('aria-label="Histórico de caixas" >', false)
            ->assertSee('aria-label="Abertura de caixa"  hidden', false);
        $this->get(route('cash-sessions.index', ['tab' => 'abertura']))->assertOk()
            ->assertSee('aria-label="Histórico de caixas"  hidden', false)
            ->assertSee('aria-label="Abertura de caixa" >', false);
    }

    public function test_closed_cash_session_can_be_downloaded_as_pdf(): void
    {
        $this->post(route('cash-sessions.store'), ['amount' => '50']);
        $session = DB::table('cash_sessions')->first();
        $this->get(route('cash-sessions.pdf', $session->id))->assertNotFound();
        $this->post(route('cash-sessions.close', $session->id), ['amount' => '48'])->assertRedirect();

        $response = $this->get(route('cash-sessions.pdf', $session->id));

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertDownload('fechamento-caixa-'.$session->id.'.pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertDatabaseHas('cash_sessions', ['id' => $session->id, 'status' => 'closed', 'expected_cash_cents' => 5000, 'counted_cash_cents' => 4800]);
        $this->get(route('cash-sessions.pdf', 999999))->assertNotFound();
    }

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
        $this->get(route('cash-sessions.index'))->assertSee('Dinheiro esperado: R$ 60,00')->assertSee('PIX')
            ->assertDontSee('>Taxas</th>', false)->assertDontSee('>Líquido</th>', false);
        $this->post(route('cash-sessions.close', $session->id), ['amount' => '58,00'])->assertRedirect(route('cash-sessions.show', $session->id));
        $this->assertDatabaseHas('cash_sessions', ['id' => $session->id, 'status' => 'closed', 'expected_cash_cents' => 6000, 'counted_cash_cents' => 5800]);
        $this->get(route('cash-sessions.show', $session->id))->assertSee('Diferença (contado menos esperado): - R$ 2,00')->assertSee('PIX')
            ->assertDontSee('>Taxas</th>', false)->assertDontSee('>Líquido</th>', false);
        $this->view('cash-sessions.pdf', [
            'session' => DB::table('cash_sessions')->where('id', $session->id)->first(),
            'payments' => collect([(object) ['payment_method_name' => 'PIX', 'gross_cents' => 1000]]),
            'movements' => collect(),
        ])->assertSee('PIX')->assertSee('R$ 10,00')->assertDontSee('<th>Taxas</th>', false)->assertDontSee('<th>Líquido</th>', false);
        $this->post(route('cash-sessions.close', $session->id), ['amount' => '100'])->assertSessionHasErrors('cash_session');
        $this->assertDatabaseHas('cash_sessions', ['id' => $session->id, 'counted_cash_cents' => 5800]);
    }

    public function test_checkout_requires_cash_opening_and_returns_to_sales(): void
    {
        $this->get(route('sales.index'))->assertOk()->assertSee('Abra o caixa para começar')
            ->assertDontSee('Iniciar venda →')->assertDontSee('data-open-payment', false);
        $this->from(route('sales.index'))->post(route('sales.store'))->assertSessionHasErrors('cash_session');
        $this->assertDatabaseCount('sales', 0);
        $this->from(route('sales.index'))->post(route('cash-sessions.store'), ['amount' => '-1', 'return_to' => 'sales'])
            ->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('cash_sessions', 0);

        $this->post(route('cash-sessions.store'), ['amount' => '50,00', 'return_to' => 'sales'])
            ->assertRedirect(route('sales.index'));
        $cash = DB::table('cash_sessions')->first();
        $this->get(route('sales.index'))->assertOk()->assertSee('Caixa: '.$cash->id)->assertDontSee('Iniciar venda');
        $this->assertDatabaseCount('sales', 1);
        $this->get(route('sales.index'))->assertOk()->assertSee('Caixa: '.$cash->id)->assertSee('data-open-payment', false);
    }

    public function test_closed_cash_blocks_stale_sale_requests(): void
    {
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $cash = DB::table('cash_sessions')->first();
        $product = Product::factory()->create(['price_cents' => 1000]);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 1, 'unit_cost' => '4']);
        $this->post(route('sales.store'));
        $sale = Sale::firstOrFail();
        $this->putJson(route('sales.items.update', [$sale, $product]), ['quantity' => 1])->assertOk();
        $this->post(route('cash-sessions.close', $cash->id), ['amount' => '0'])->assertSessionHasNoErrors();

        $this->get(route('sales.index'))->assertOk()->assertSee('Abra o caixa para começar')->assertDontSee('data-open-payment', false);
        $this->putJson(route('sales.items.update', [$sale, $product]), ['quantity' => 0])
            ->assertUnprocessable()->assertJsonValidationErrors('cash_session');
        $this->post(route('sales.finalize', $sale), ['payment_method' => 'pix'])->assertSessionHasErrors('cash_session');
        $this->post(route('sales.store'))->assertSessionHasErrors('cash_session');
        $this->assertDatabaseCount('sale_payments', 0);
        $this->assertDatabaseCount('sale_item_allocations', 0);
        $this->assertDatabaseHas('sales', ['id' => $sale->id, 'status' => 'open', 'total_cents' => 1000]);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 1]);
    }

    public function test_invalid_cash_amount_is_rejected(): void
    {
        $this->post(route('cash-sessions.store'), ['amount' => '-1'])->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('cash_sessions', 0);
    }

    public function test_cash_movements_change_expected_balance_and_are_idempotent(): void
    {
        $this->post(route('cash-sessions.store'), ['amount' => '50,00']);
        $session = DB::table('cash_sessions')->first();
        $url = route('cash-sessions.movements.store', $session->id);
        $entry = ['operation_key' => 'e30329b0-bbd5-4ede-8a28-27708f19f4bf', 'type' => 'deposit', 'movement_amount' => '10,00', 'description' => 'Troco'];
        $this->post($url, $entry)->assertSessionHasNoErrors();
        $this->post($url, $entry)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('cash_movements', 1);
        $this->post($url, array_replace($entry, ['movement_amount' => '11,00']))->assertSessionHasErrors('movement');
        $this->post($url, ['operation_key' => 'b3bd0c87-9002-4909-9624-e890a7e43e18', 'type' => 'withdrawal', 'movement_amount' => '5,00', 'description' => 'Retirada'])->assertSessionHasNoErrors();
        $this->get(route('cash-sessions.index'))->assertSee('Dinheiro esperado: R$ 55,00')->assertSee('Troco')->assertSee('Retirada');
        $this->post(route('cash-sessions.close', $session->id), ['amount' => '55,00'])->assertRedirect();
        $this->assertDatabaseHas('cash_sessions', ['id' => $session->id, 'expected_cash_cents' => 5500]);
        $this->get(route('cash-sessions.show', $session->id))->assertSee('Troco')->assertSee('Retirada');
        $this->post($url, ['operation_key' => 'ef933c84-5d0c-4054-9063-ec2b22fa154e', 'type' => 'deposit', 'movement_amount' => '1', 'description' => 'Tardia'])->assertSessionHasErrors('cash_session');
        $this->assertDatabaseCount('cash_movements', 2);
    }

    public function test_invalid_movement_does_not_change_balance(): void
    {
        $this->post(route('cash-sessions.store'), ['amount' => '50,00']);
        $session = DB::table('cash_sessions')->first();
        $this->post(route('cash-sessions.movements.store', $session->id), ['operation_key' => 'invalid', 'type' => 'other', 'movement_amount' => '0', 'description' => ''])
            ->assertSessionHasErrors(['operation_key', 'type', 'movement_amount', 'description']);
        $this->assertDatabaseCount('cash_movements', 0);
        $this->get(route('cash-sessions.index'))->assertSee('Dinheiro esperado: R$ 50,00');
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
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'))->assertRedirect();
        $this->post(route('sales.store'))->assertRedirect();
        $this->assertSame(1, DB::table('sales')->where('status', 'open')->count());
    }
}
