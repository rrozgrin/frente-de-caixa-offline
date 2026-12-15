<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FinalizeSaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_finalizing_sale_records_fifo_cost_payment_fee_and_change_once(): void
    {
        $product = Product::factory()->create(['price_cents' => 1000]);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 2, 'unit_cost' => '4,00']);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 2, 'unit_cost' => '5,00']);
        DB::table('payment_methods')->where('code', 'cash')->update(['fee_basis_points' => 250]);
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $sale = Sale::firstOrFail();
        $this->putJson(route('sales.items.update', [$sale, $product]), ['quantity' => 3])->assertOk();
        $data = ['payment_method' => 'cash', 'received_amount' => '50,00'];
        $this->post(route('sales.finalize', $sale), $data)->assertRedirect()->assertSessionHas('status', 'Venda finalizada. Troco: R$ 20,00.');
        $this->assertDatabaseHas('sales', ['id' => $sale->id, 'status' => 'finalized', 'total_cents' => 3000]);
        $this->assertNotNull($sale->fresh()->finalized_at);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 1]);
        $this->assertDatabaseHas('sale_payments', ['sale_id' => $sale->id, 'amount_cents' => 3000, 'received_amount_cents' => 5000, 'change_amount_cents' => 2000, 'fee_basis_points' => 250, 'fee_cents' => 75]);
        $this->assertDatabaseCount('sale_item_allocations', 2);
        $this->assertDatabaseHas('sale_item_allocations', ['quantity' => 2, 'unit_cost_cents' => 400]);
        $this->assertDatabaseHas('sale_item_allocations', ['quantity' => 1, 'unit_cost_cents' => 500]);
        $this->post(route('sales.finalize', $sale), $data)->assertSessionHasErrors('sale');
        $this->assertDatabaseCount('sale_payments', 1);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 1]);
    }

    public function test_insufficient_cash_and_changed_stock_do_not_finalize_or_consume_anything(): void
    {
        $first = Product::factory()->create(['price_cents' => 1000]);
        $second = Product::factory()->create(['price_cents' => 1000]);
        foreach ([$first, $second] as $product) {
            $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 1, 'unit_cost' => '4']);
        }
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $sale = Sale::firstOrFail();
        foreach ([$first, $second] as $product) {
            $this->putJson(route('sales.items.update', [$sale, $product]), ['quantity' => 1]);
        }
        $this->post(route('sales.finalize', $sale), ['payment_method' => 'cash', 'received_amount' => '1'])->assertSessionHasErrors('received_amount');
        $this->post(route('stock-losses.store', $second), ['quantity' => 1, 'reason' => 'Perda']);
        $this->post(route('sales.finalize', $sale), ['payment_method' => 'pix'])->assertSessionHasErrors('quantity');
        $this->assertDatabaseHas('products', ['id' => $first->id, 'stock_quantity' => 1]);
        $this->assertDatabaseHas('sales', ['id' => $sale->id, 'status' => 'open']);
        $this->assertDatabaseCount('sale_payments', 0);
        $this->assertDatabaseCount('sale_item_allocations', 0);
    }

    public function test_empty_sale_cannot_be_finalized(): void
    {
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $this->post(route('sales.finalize', Sale::firstOrFail()), ['payment_method' => 'pix'])->assertSessionHasErrors('sale');
    }

    public function test_card_fee_is_preserved_when_configuration_changes(): void
    {
        $product = Product::factory()->create(['price_cents' => 999]);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 1, 'unit_cost' => '4']);
        DB::table('payment_methods')->where('code', 'credit')->update(['fee_basis_points' => 250]);
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $sale = Sale::firstOrFail();
        $this->putJson(route('sales.items.update', [$sale, $product]), ['quantity' => 1]);
        $this->post(route('sales.finalize', $sale), ['payment_method' => 'credit'])->assertSessionHasNoErrors();
        DB::table('payment_methods')->where('code', 'credit')->update(['fee_basis_points' => 300]);
        $this->assertDatabaseHas('sale_payments', ['sale_id' => $sale->id, 'fee_basis_points' => 250, 'fee_cents' => 25, 'received_amount_cents' => null, 'change_amount_cents' => null]);
    }

    public function test_backdated_sale_uses_selected_date_for_reports_and_receivables_but_current_cash_session(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-15 15:00:00', 'UTC'));
        $product = Product::factory()->create(['name' => 'Empanada retroativa', 'price_cents' => 1000]);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 1, 'unit_cost' => '4']);
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $cashId = DB::table('cash_sessions')->where('status', 'open')->value('id');
        $this->post(route('sales.store'));
        $sale = Sale::firstOrFail();
        $this->putJson(route('sales.items.update', [$sale, $product]), ['quantity' => 1])->assertOk();

        $this->post(route('sales.finalize', $sale), ['payment_method' => 'credit', 'sale_date' => '2026-11-01'])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('sales', ['id' => $sale->id, 'cash_session_id' => $cashId, 'sold_at' => '2026-11-01 03:00:00', 'finalized_at' => '2026-12-15 15:00:00']);
        $this->assertDatabaseHas('receivables', ['due_on' => '2026-12-01', 'received_on' => '2026-12-01']);
        $this->get(route('reports.financial', ['start' => '2026-11-01', 'end' => '2026-11-01']))->assertOk()->assertSee('R$ 10,00');
        $this->get(route('reports.product-sales', ['start' => '2026-11-01', 'end' => '2026-11-01']))->assertOk()->assertSee('Empanada retroativa');
        $this->get(route('sale-history.index', ['start' => '2026-11-01', 'end' => '2026-11-01']))->assertOk()->assertSee('01/11/2026');
    }

    public function test_future_or_invalid_sale_dates_are_rejected(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-15 15:00:00', 'UTC'));
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $sale = Sale::firstOrFail();
        foreach (['2026-12-16', '2026-02-30', 'invalid'] as $date) {
            $this->post(route('sales.finalize', $sale), ['payment_method' => 'pix', 'sale_date' => $date])->assertSessionHasErrors('sale_date');
        }
        $this->assertDatabaseHas('sales', ['id' => $sale->id, 'status' => 'open']);
    }

    public function test_backdated_cash_sale_appears_in_cash_reports_on_sale_date(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-15 15:00:00', 'UTC'));
        $product = Product::factory()->create(['price_cents' => 1000]);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 1, 'unit_cost' => '4']);
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $sale = Sale::firstOrFail();
        $this->putJson(route('sales.items.update', [$sale, $product]), ['quantity' => 1])->assertOk();
        $this->post(route('sales.finalize', $sale), ['payment_method' => 'cash', 'received_amount' => '10', 'sale_date' => '2026-11-01'])->assertSessionHasNoErrors();

        $period = ['start' => '2026-11-01', 'end' => '2026-11-01'];
        $this->get(route('reports.cash-flow', $period))->assertOk()->assertSee('R$ 10,00');
        $this->get(route('reports.cash-movements', $period))->assertOk()->assertSee('R$ 10,00');
    }
}
