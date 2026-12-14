<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SaleHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_history_filters_by_local_date_and_excludes_cancellations_from_total(): void
    {
        $first = DB::table('sales')->insertGetId(['status' => 'finalized', 'total_cents' => 1200, 'finalized_at' => '2026-06-02 02:30:00', 'created_at' => '2026-06-02 02:00:00', 'updated_at' => '2026-06-02 02:30:00']);
        $canceled = DB::table('sales')->insertGetId(['status' => 'canceled', 'total_cents' => 5000, 'canceled_at' => '2026-06-01 15:00:00', 'created_at' => '2026-06-01 14:00:00', 'updated_at' => '2026-06-01 15:00:00']);
        $other = DB::table('sales')->insertGetId(['status' => 'finalized', 'total_cents' => 3500, 'finalized_at' => '2026-06-02 03:01:00', 'created_at' => '2026-06-02 03:00:00', 'updated_at' => '2026-06-02 03:01:00']);
        $this->get(route('sale-history.index', ['start' => '2026-06-01', 'end' => '2026-06-01']))
            ->assertOk()->assertSee('Venda nº '.$first)->assertSee('Venda nº '.$canceled)->assertDontSee('Venda nº '.$other)->assertSee('12,00');
        $this->get(route('sale-history.index', ['number' => $other]))->assertSee('Venda nº '.$other)->assertDontSee('Venda nº '.$first)->assertSee('35,00');
        $this->get(route('sale-history.index', ['end' => '2026-06-01']))->assertOk()->assertSee('Venda nº '.$first);
        $this->get(route('sale-history.index', ['start' => '2026-06-02', 'end' => '2026-06-01']))->assertSessionHasErrors('end');
    }

    public function test_detail_displays_historical_items_and_payment(): void
    {
        $product = Product::factory()->create(['name' => 'Carne', 'price_cents' => 1000]);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 1, 'unit_cost' => '4']);
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $sale = Sale::firstOrFail();
        $this->putJson(route('sales.items.update', [$sale, $product]), ['quantity' => 1]);
        $this->post(route('sales.finalize', $sale), ['payment_method' => 'cash', 'received_amount' => '20']);
        $product->update(['name' => 'Alterado', 'price_cents' => 1200]);
        $this->get(route('sale-history.show', $sale))->assertOk()->assertSee('Carne')->assertDontSee('Alterado')->assertSee('Dinheiro')->assertSee('10,00')->assertSee('20,00');
    }

    public function test_detail_shows_fifo_costs_and_original_payment_rate(): void
    {
        $product = Product::factory()->create(['name' => 'Carne', 'price_cents' => 1000]);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 2, 'unit_cost' => '4,00']);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 2, 'unit_cost' => '5,00']);
        DB::table('payment_methods')->where('code', 'pix')->update(['fee_basis_points' => 250]);
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $sale = Sale::firstOrFail();
        $this->putJson(route('sales.items.update', [$sale, $product]), ['quantity' => 3]);
        $this->post(route('sales.finalize', $sale), ['payment_method' => 'pix'])->assertSessionHasNoErrors();
        DB::table('payment_methods')->where('code', 'pix')->update(['fee_basis_points' => 500]);

        $this->get(route('sale-history.show', $sale))->assertOk()
            ->assertSee('Custo total registrado: R$ 13,00')
            ->assertSee('2 × R$ 4,00 de custo')
            ->assertSee('1 × R$ 5,00 de custo')
            ->assertSee('Taxa registrada: 2,50% — R$ 0,75');
    }
}
