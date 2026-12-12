<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockEntryTest extends TestCase
{
    use RefreshDatabase;

    public function test_history_shows_only_entries_for_the_selected_product(): void
    {
        $product = Product::factory()->create(['name' => 'Carne']);
        $other = Product::factory()->create();
        $this->post(route('stock-entries.store', $product), ['quantity' => 3, 'unit_cost' => '4,50', 'origin' => 'purchase']);
        $this->post(route('stock-entries.store', $other), ['quantity' => 9, 'unit_cost' => '7,00', 'origin' => 'production']);

        $this->get(route('stock-entries.index', $product))
            ->assertOk()
            ->assertSee('Carne')
            ->assertSee('Compra')
            ->assertSee('13,50')
            ->assertDontSee('Produção própria');
    }

    public function test_entries_update_stock_and_preserve_cost_and_origin(): void
    {
        $product = Product::factory()->create();
        $this->post(route('stock-entries.store', $product), ['quantity' => 3, 'unit_cost' => '4,50', 'origin' => 'purchase'])->assertRedirect()->assertSessionHas('status', 'Entrada registrada. Custo total: R$ 13,50.');
        $this->post(route('stock-entries.store', $product), ['quantity' => 2, 'unit_cost' => '5,25', 'origin' => 'production'])->assertRedirect();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 5]);
        $this->assertDatabaseHas('stock_entries', ['product_id' => $product->id, 'quantity' => 3, 'remaining_quantity' => 3, 'unit_cost_cents' => 450, 'origin' => 'purchase']);
        $this->assertDatabaseHas('stock_entries', ['product_id' => $product->id, 'quantity' => 2, 'unit_cost_cents' => 525, 'origin' => 'production']);
    }

    public function test_invalid_entry_does_not_change_stock(): void
    {
        $product = Product::factory()->create();
        $this->post(route('stock-entries.store', $product), ['quantity' => 0, 'unit_cost' => '-1', 'origin' => 'invalid'])->assertSessionHasErrors(['quantity', 'unit_cost', 'origin']);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 0]);
        $this->assertDatabaseCount('stock_entries', 0);
    }
}
