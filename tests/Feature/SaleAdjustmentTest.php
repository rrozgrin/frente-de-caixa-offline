<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SaleAdjustmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_period_adjustment_updates_only_selected_sales_and_recalculates_receivables(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-15 15:00:00', 'UTC'));
        $product = Product::factory()->create(['name' => 'Carne', 'price_cents' => 1000]);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 2, 'unit_cost' => '4']);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 2, 'unit_cost' => '6']);
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $sale = Sale::firstOrFail();
        $this->putJson(route('sales.items.update', [$sale, $product]), ['quantity' => 3])->assertOk();
        $this->post(route('sales.finalize', $sale), ['sale_date' => '2026-11-05', 'payments' => [
            ['payment_method' => 'credit', 'amount' => '20'], ['payment_method' => 'pix', 'amount' => '10'],
        ]])->assertSessionHasNoErrors();
        $credit = DB::table('payment_methods')->where('code', 'credit')->value('id');
        $pix = DB::table('payment_methods')->where('code', 'pix')->value('id');
        $stock = $product->fresh()->stock_quantity;

        $this->get(route('sale-adjustments.index', ['start' => '2026-11-01', 'end' => '2026-11-30']))->assertOk()->assertSee('Carne');
        $response = $this->post(route('sale-adjustments.preview'), ['start' => '2026-11-01', 'end' => '2026-11-30', 'costs' => [$product->id => '5,50'], 'fees' => [$credit => '2,50', $pix => '0']]);
        $response->assertOk()->assertSee('R$ 16,50')->assertSee('2,50%');
        $this->assertDatabaseHas('sale_item_allocations', ['unit_cost_cents' => 400]);
        $token = $response->viewData('token');
        $this->post(route('sale-adjustments.apply'), ['token' => $token])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('sale_item_allocations', 2);
        $this->assertSame([550, 550], DB::table('sale_item_allocations')->orderBy('id')->pluck('unit_cost_cents')->all());
        $this->assertDatabaseHas('sale_payments', ['sale_id' => $sale->id, 'payment_method_id' => $credit, 'fee_basis_points' => 250, 'fee_cents' => 50]);
        $this->assertDatabaseHas('sale_payments', ['sale_id' => $sale->id, 'payment_method_id' => $pix, 'fee_basis_points' => 0, 'fee_cents' => 0]);
        $this->assertSame($stock, $product->fresh()->stock_quantity);
        $this->get(route('reports.financial', ['start' => '2026-11-01', 'end' => '2026-11-30']))->assertOk()->assertSee('R$ 16,50');
        $this->get(route('receivables.index'))->assertOk()->assertSee('R$ 19,50');
        $this->post(route('sale-adjustments.apply'), ['token' => $token])->assertSessionHasErrors('adjustments');
        $this->post(route('sale-history.cancel', $sale), ['confirm' => '1'])->assertSessionHasNoErrors();
        $this->assertSame($stock + 3, $product->fresh()->stock_quantity);
    }

    public function test_preview_rejects_invalid_values_and_out_of_period_products(): void
    {
        $product = Product::factory()->create();
        $base = ['start' => '2026-11-01', 'end' => '2026-11-30'];
        $this->post(route('sale-adjustments.preview'), $base + ['costs' => [$product->id => '-1']])->assertSessionHasErrors();
        $this->post(route('sale-adjustments.preview'), $base + ['fees' => [1 => '101']])->assertSessionHasErrors();
        $this->post(route('sale-adjustments.preview'), $base + ['costs' => [$product->id => '5']])->assertSessionHasErrors('adjustments');
        $this->post(route('sale-adjustments.preview'), $base)->assertSessionHasErrors('adjustments');
    }

    public function test_changed_values_after_preview_prevent_the_entire_update(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-15 15:00:00', 'UTC'));
        $product = Product::factory()->create(['price_cents' => 1000]);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 1, 'unit_cost' => '4']);
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $sale = Sale::firstOrFail();
        $this->putJson(route('sales.items.update', [$sale, $product]), ['quantity' => 1]);
        $this->post(route('sales.finalize', $sale), ['payment_method' => 'pix']);
        $pix = DB::table('payment_methods')->where('code', 'pix')->value('id');
        $response = $this->post(route('sale-adjustments.preview'), ['start' => '2026-12-15', 'end' => '2026-12-15', 'costs' => [$product->id => '5'], 'fees' => [$pix => '2']]);
        DB::table('sale_payments')->where('sale_id', $sale->id)->update(['fee_cents' => 1]);
        $this->post(route('sale-adjustments.apply'), ['token' => $response->viewData('token')])->assertSessionHasErrors('adjustments');
        $this->assertDatabaseHas('sale_item_allocations', ['unit_cost_cents' => 400]);
        $this->assertDatabaseHas('sale_payments', ['sale_id' => $sale->id, 'fee_cents' => 1]);
    }

    public function test_cost_and_fee_changes_exclude_sales_outside_period_and_canceled_sales(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-15 15:00:00', 'UTC'));
        $product = Product::factory()->create(['price_cents' => 1000]);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 3, 'unit_cost' => '4']);
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        foreach (['2026-11-05', '2026-11-06', '2026-10-05'] as $date) {
            $this->post(route('sales.store'));
            $sale = Sale::query()->where('status', 'open')->firstOrFail();
            $this->putJson(route('sales.items.update', [$sale, $product]), ['quantity' => 1]);
            $this->post(route('sales.finalize', $sale), ['payment_method' => 'pix', 'sale_date' => $date])->assertSessionHasNoErrors();
            $sales[] = $sale->id;
        }
        $this->post(route('sale-history.cancel', $sales[1]), ['confirm' => '1'])->assertSessionHasNoErrors();
        $pix = DB::table('payment_methods')->where('code', 'pix')->value('id');
        $response = $this->post(route('sale-adjustments.preview'), ['start' => '2026-11-01', 'end' => '2026-11-30', 'costs' => [$product->id => '0'], 'fees' => [$pix => '3']]);
        $this->post(route('sale-adjustments.apply'), ['token' => $response->viewData('token')])->assertSessionHasNoErrors();
        foreach ($sales as $index => $id) {
            $cost = DB::table('sale_item_allocations')->join('sale_items', 'sale_items.id', '=', 'sale_item_allocations.sale_item_id')->where('sale_items.sale_id', $id)->value('sale_item_allocations.unit_cost_cents');
            $this->assertSame($index === 0 ? 0 : 400, $cost);
            $this->assertDatabaseHas('sale_payments', ['sale_id' => $id, 'fee_cents' => $index === 0 ? 30 : 0]);
        }
    }
}
