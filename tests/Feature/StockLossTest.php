<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StockLossTest extends TestCase
{
    use RefreshDatabase;

    public function test_loss_consumes_oldest_entries_and_preserves_costs(): void
    {
        $product = Product::factory()->create(['price_cents' => 1000]);
        $url = route('stock-entries.store', $product);
        $this->post($url, ['origin' => 'purchase', 'quantity' => 2, 'unit_cost' => '4,00']);
        $this->post($url, ['origin' => 'purchase', 'quantity' => 3, 'unit_cost' => '5,00']);
        $this->post(route('stock-losses.store', $product), ['quantity' => 3, 'reason' => 'Queimadas'])->assertRedirect();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 2]);
        $this->assertDatabaseHas('stock_losses', ['product_id' => $product->id, 'quantity' => 3, 'cost_cents' => 1300, 'unit_sale_price_cents' => 1000, 'reason' => 'Queimadas']);
        $entries = DB::table('stock_entries')->orderBy('id')->get();
        $this->assertSame(0, $entries[0]->remaining_quantity);
        $this->assertSame(2, $entries[1]->remaining_quantity);
        $this->assertDatabaseHas('stock_loss_allocations', ['stock_entry_id' => $entries[0]->id, 'quantity' => 2, 'unit_cost_cents' => 400]);
        $this->assertDatabaseHas('stock_loss_allocations', ['stock_entry_id' => $entries[1]->id, 'quantity' => 1, 'unit_cost_cents' => 500]);
        $this->get(route('stock-losses.create', $product))->assertOk()->assertSee('13,00')->assertSee('30,00')->assertSee('Queimadas');
    }

    public function test_invalid_or_inconsistent_stock_rolls_back_loss(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 2]);
        $this->post(route('stock-losses.store', $product), ['quantity' => 3, 'reason' => 'Perda'])->assertSessionHasErrors('quantity');
        $this->post(route('stock-losses.store', $product), ['quantity' => 1, 'reason' => 'Perda'])->assertSessionHasErrors('quantity');
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 2]);
        $this->assertDatabaseCount('stock_losses', 0);
    }
}
