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

    public function test_sale_profit_sums_costs_of_all_items_without_payment_duplication(): void
    {
        $first = Product::factory()->create(['price_cents' => 1000]);
        $second = Product::factory()->create(['price_cents' => 2000]);
        $this->post(route('stock-entries.store', $first), ['origin' => 'purchase', 'quantity' => 2, 'unit_cost' => '4']);
        $this->post(route('stock-entries.store', $second), ['origin' => 'purchase', 'quantity' => 1, 'unit_cost' => '5']);
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $sale = Sale::firstOrFail();
        $this->putJson(route('sales.items.update', [$sale, $first]), ['quantity' => 2])->assertOk();
        $this->putJson(route('sales.items.update', [$sale, $second]), ['quantity' => 1])->assertOk();
        $this->post(route('sales.finalize', $sale), ['payments' => [
            ['payment_method' => 'pix', 'amount' => '10'],
            ['payment_method' => 'credit', 'amount' => '30'],
        ]])->assertSessionHasNoErrors();

        $this->get(route('sale-history.index', ['number' => $sale->id]))->assertOk()
            ->assertSee('R$ 13,00')->assertSee('R$ 27,00')->assertSee('67,50%');
    }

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
            ->assertSee('R$ 4,33')->assertSee('R$ 13,00')->assertSee('R$ 17,00')->assertSee('56,67%')
            ->assertDontSee('Entrada nº')->assertDontSee('de custo</li>', false)
            ->assertSee('Taxa registrada: 2,50% — R$ 0,75');
        DB::table('stock_entries')->where('product_id', $product->id)->update(['unit_cost_cents' => 999]);
        $this->get(route('sale-history.index', ['number' => $sale->id]))->assertOk()
            ->assertSee('R$ 13,00')->assertSee('R$ 17,00')->assertSee('56,67%');

        $this->post(route('sale-history.cancel', $sale), ['confirm' => '1'])->assertSessionHasNoErrors();
        $this->get(route('sale-history.index', ['number' => $sale->id]))->assertOk()->assertSee('Cancelada')
            ->assertDontSee('R$ 17,00')->assertDontSee('56,67%');

        DB::table('sale_item_allocations')->where('quantity', 1)->delete();
        $this->get(route('sale-history.show', $sale))->assertOk()->assertDontSee('R$ 17,00')->assertDontSee('56,67%');
        $this->get(route('sale-history.index', ['number' => $sale->id]))->assertOk()->assertDontSee('R$ 13,00');

    }
}
