<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SaleOpeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_automatically_starts_recovers_and_replaces_closed_sales(): void
    {
        $this->post(route('cash-sessions.store'), ['amount' => '0', 'return_to' => 'sales'])->assertRedirect(route('sales.index'));
        $this->get(route('sales.index'))->assertOk()->assertSee('data-open-payment', false)->assertDontSee('Iniciar venda');
        $first = Sale::where('status', 'open')->firstOrFail();
        $product = Product::factory()->create(['price_cents' => 1000]);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 2, 'unit_cost' => '4']);
        $this->putJson(route('sales.items.update', [$first, $product]), ['quantity' => 1])->assertOk();

        $this->get(route('sales.index'))->assertOk()->assertSee('Venda nº '.$first->id.' aberta.')->assertSee('1 × R$ 10,00');
        $this->assertDatabaseCount('sales', 1);
        $this->post(route('sales.finalize', $first), ['payment_method' => 'pix'])->assertSessionHasNoErrors();
        $this->get(route('sales.index'))->assertOk()->assertSee('0 itens');
        $second = Sale::where('status', 'open')->firstOrFail();
        $this->assertNotSame($first->id, $second->id);
        $this->post(route('sales.cancel', $second))->assertRedirect(route('sales.index'));
        $this->get(route('sales.index'))->assertOk()->assertSee('0 itens')->assertSee('data-open-payment', false);
        $this->assertDatabaseCount('sales', 3);
        $this->assertSame(1, Sale::where('status', 'open')->count());
    }

    public function test_open_sale_is_recovered_and_repeated_opening_does_not_duplicate_it(): void
    {
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'))->assertRedirect(route('sales.index'));
        $sale = Sale::firstOrFail();
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'))->assertRedirect(route('sales.index'));
        $this->assertDatabaseCount('sales', 1);
        $this->get(route('sales.index'))->assertOk()->assertSee('Venda nº '.$sale->id.' aberta.');
    }

    public function test_database_rejects_multiple_open_sales(): void
    {
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $this->expectException(QueryException::class);
        DB::table('sales')->insert(['status' => 'open', 'total_cents' => 0]);
    }

    public function test_cancel_closes_sale_and_allows_a_new_sale(): void
    {
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $sale = Sale::firstOrFail();
        $this->post(route('sales.cancel', $sale))->assertRedirect();
        $this->assertDatabaseHas('sales', ['id' => $sale->id, 'status' => 'canceled']);
        $this->assertNotNull($sale->fresh()->canceled_at);
        $this->post(route('sales.cancel', $sale))->assertSessionHas('status', 'Esta venda já foi encerrada.');
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $this->assertDatabaseCount('sales', 2);
        $this->assertSame(1, Sale::where('status', 'open')->count());
    }
}
