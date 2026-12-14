<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductSalesReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_aggregates_fifo_costs_without_duplicating_sales(): void
    {
        $this->travelTo(now()->setTimezone('UTC')->setDate(2026, 6, 2)->setTime(2, 30));
        $product = Product::factory()->create(['name' => 'Carne', 'price_cents' => 1000]);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 2, 'unit_cost' => '4']);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 2, 'unit_cost' => '5']);
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $sale = Sale::where('status', 'open')->firstOrFail();
        $this->putJson(route('sales.items.update', [$sale, $product]), ['quantity' => 3]);
        $this->post(route('sales.finalize', $sale), ['payment_method' => 'pix'])->assertSessionHasNoErrors();
        $product->update(['name' => 'Nome novo']);
        $this->get(route('reports.product-sales', ['start' => '2026-06-01', 'end' => '2026-06-01']))
            ->assertOk()->assertSee('Carne')->assertDontSee('Nome novo')->assertSee('Quantidade vendida: 3')
            ->assertSee('Faturamento: R$ 30,00')->assertSee('Custo dos produtos vendidos: R$ 13,00')
            ->assertSee('Faturamento menos custo dos produtos: R$ 17,00');
        $this->get(route('reports.product-sales', ['start' => '2026-06-02', 'end' => '2026-06-02']))->assertSee('Nenhuma venda finalizada no período.');
        DB::table('sale_item_allocations')->delete();
        $this->get(route('reports.product-sales', ['start' => '2026-06-01', 'end' => '2026-06-01']))
            ->assertSee('O custo está incompleto')->assertDontSee('Faturamento menos custo dos produtos:');
    }

    public function test_cancelled_sales_are_excluded_and_invalid_dates_rejected(): void
    {
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $sale = Sale::firstOrFail();
        $this->post(route('sales.cancel', $sale));
        $this->get(route('reports.product-sales'))->assertOk()->assertSee('Nenhuma venda finalizada no período.');
        $this->get(route('reports.product-sales', ['start' => '2026-06-02', 'end' => '2026-06-01']))->assertSessionHasErrors('end');
    }
}
