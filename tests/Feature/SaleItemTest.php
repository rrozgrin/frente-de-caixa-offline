<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaleItemTest extends TestCase
{
    use RefreshDatabase;

    public function test_item_is_persisted_recovered_and_limited_by_stock(): void
    {
        $product = Product::factory()->create(['name' => 'Carne', 'price_cents' => 850, 'stock_quantity' => 3]);
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $sale = Sale::firstOrFail();
        $url = route('sales.items.update', [$sale, $product]);
        $this->putJson($url, ['quantity' => 2])->assertOk()->assertJsonPath('total_cents', 1700);
        $this->get(route('sales.index'))->assertSee('Carne')->assertSee('2 × R$');
        $product->update(['price_cents' => 1000]);
        $this->get(route('sales.index'))->assertSee('Preço registrado nesta venda: R$ 8,50');
        $this->putJson($url, ['quantity' => 3])->assertOk()->assertJsonPath('total_cents', 2550);
        $this->putJson($url, ['quantity' => 4])->assertUnprocessable()->assertJsonValidationErrors('quantity');
        $this->assertDatabaseHas('sale_items', ['sale_id' => $sale->id, 'quantity' => 3, 'unit_price_cents' => 850]);
        $this->assertSame(3, $product->fresh()->stock_quantity);
        $this->putJson($url, ['quantity' => 0])->assertOk()->assertJsonPath('total_cents', 0);
        $this->assertDatabaseCount('sale_items', 0);
    }

    public function test_unavailable_products_and_closed_sales_are_rejected(): void
    {
        $product = Product::factory()->create(['name' => 'Produto indisponível exclusivo', 'stock_quantity' => 0]);
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $sale = Sale::firstOrFail();
        $url = route('sales.items.update', [$sale, $product]);
        $this->get(route('sales.index'))->assertDontSee($product->name);
        $this->putJson($url, ['quantity' => 1])->assertUnprocessable();
        $this->post(route('sales.cancel', $sale));
        $this->putJson($url, ['quantity' => 0])->assertUnprocessable();
        $this->assertDatabaseCount('sale_items', 0);
    }

    public function test_clearing_open_sale_removes_all_items_and_preserves_stock_and_sale(): void
    {
        $first = Product::factory()->create(['price_cents' => 850, 'stock_quantity' => 3]);
        $second = Product::factory()->create(['price_cents' => 500, 'stock_quantity' => 4]);
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $sale = Sale::firstOrFail();
        $this->putJson(route('sales.items.update', [$sale, $first]), ['quantity' => 2])->assertOk();
        $this->putJson(route('sales.items.update', [$sale, $second]), ['quantity' => 1])->assertOk();

        $this->post(route('sales.clear', $sale))->assertRedirect(route('sales.index'))
            ->assertSessionHas('status', 'Venda limpa. Você pode começar novamente.');

        $this->assertDatabaseHas('sales', ['id' => $sale->id, 'status' => 'open', 'total_cents' => 0]);
        $this->assertDatabaseCount('sale_items', 0);
        $this->assertDatabaseCount('sale_payments', 0);
        $this->assertDatabaseHas('products', ['id' => $first->id, 'stock_quantity' => 3]);
        $this->assertDatabaseHas('products', ['id' => $second->id, 'stock_quantity' => 4]);
        $this->putJson(route('sales.items.update', [$sale, $first]), ['quantity' => 1])->assertOk()->assertJsonPath('total_cents', 850);
    }

    public function test_clearing_closed_sale_does_not_change_its_items_or_payments(): void
    {
        $product = Product::factory()->create(['price_cents' => 1000]);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 1, 'unit_cost' => '4']);
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $sale = Sale::firstOrFail();
        $this->putJson(route('sales.items.update', [$sale, $product]), ['quantity' => 1])->assertOk();
        $this->post(route('sales.finalize', $sale), ['payment_method' => 'pix'])->assertSessionHasNoErrors();

        $this->post(route('sales.clear', $sale))->assertSessionHasErrors('sale');

        $this->assertDatabaseHas('sales', ['id' => $sale->id, 'status' => 'finalized', 'total_cents' => 1000]);
        $this->assertDatabaseHas('sale_items', ['sale_id' => $sale->id, 'quantity' => 1]);
        $this->assertDatabaseCount('sale_payments', 1);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 0]);
    }
}
