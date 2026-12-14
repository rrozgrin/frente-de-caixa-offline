<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StockCorrectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_entry_correction_updates_remaining_stock_without_changing_historical_cost(): void
    {
        $product = Product::factory()->create(['price_cents' => 1000]);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 5, 'unit_cost' => '4']);
        $entry = DB::table('stock_entries')->first();
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $sale = Sale::where('status', 'open')->firstOrFail();
        $this->putJson(route('sales.items.update', [$sale, $product]), ['quantity' => 2]);
        $this->post(route('sales.finalize', $sale), ['payment_method' => 'pix']);
        $url = route('stock-entries.update', [$product, $entry->id]);
        $this->put($url, ['origin' => 'purchase', 'quantity' => 4, 'unit_cost' => '5'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('stock_entries', ['id' => $entry->id, 'quantity' => 4, 'remaining_quantity' => 2, 'unit_cost_cents' => 500]);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 2]);
        $this->assertDatabaseHas('sale_item_allocations', ['stock_entry_id' => $entry->id, 'quantity' => 2, 'unit_cost_cents' => 400]);
        $this->put($url, ['origin' => 'purchase', 'quantity' => 1, 'unit_cost' => '5'])->assertSessionHasErrors('quantity');
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 2]);
        $this->put($url, ['origin' => 'purchase', 'quantity' => 6, 'unit_cost' => '5'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 4]);
        $other = Product::factory()->create();
        $this->put(route('stock-entries.update', [$other, $entry->id]), ['origin' => 'purchase', 'quantity' => 6, 'unit_cost' => '5'])->assertNotFound();
    }

    public function test_loss_correction_restores_fifo_entries_and_excludes_it_from_report_once(): void
    {
        $this->travelTo(now()->setTimezone('UTC')->setDate(2026, 6, 1)->setTime(15, 0));
        $product = Product::factory()->create(['price_cents' => 1000]);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 2, 'unit_cost' => '4']);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 2, 'unit_cost' => '5']);
        $this->post(route('stock-losses.store', $product), ['quantity' => 3, 'reason' => 'Erro']);
        $loss = DB::table('stock_losses')->first();
        $url = route('stock-losses.correct', [$product, $loss->id]);
        $this->post($url, [])->assertSessionHasErrors('confirm');
        $this->post($url, ['confirm' => '1'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 4]);
        $entries = DB::table('stock_entries')->orderBy('id')->get();
        $this->assertSame(2, $entries[0]->remaining_quantity);
        $this->assertSame(2, $entries[1]->remaining_quantity);
        $this->get(route('reports.financial', ['start' => '2026-06-01', 'end' => '2026-06-01']))->assertSee('Custo das perdas: R$ 0,00');
        $this->get(route('stock-losses.create', $product))->assertSee('Perda corrigida.');
        $this->post($url, ['confirm' => '1'])->assertSessionHasErrors('loss');
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 4]);
    }

    public function test_inconsistent_allocation_rolls_back_entire_loss_correction(): void
    {
        $product = Product::factory()->create(['price_cents' => 1000]);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 1, 'unit_cost' => '4']);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 1, 'unit_cost' => '5']);
        $this->post(route('stock-losses.store', $product), ['quantity' => 2, 'reason' => 'Erro']);
        $loss = DB::table('stock_losses')->first();
        $entries = DB::table('stock_entries')->orderBy('id')->get();
        DB::table('stock_entries')->where('id', $entries[1]->id)->update(['remaining_quantity' => 1]);

        $this->post(route('stock-losses.correct', [$product, $loss->id]), ['confirm' => '1'])->assertSessionHasErrors('loss');
        $this->assertDatabaseHas('stock_entries', ['id' => $entries[0]->id, 'remaining_quantity' => 0]);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 0]);
        $this->assertDatabaseCount('stock_loss_corrections', 0);
    }

    public function test_unused_entry_can_be_corrected_to_zero(): void
    {
        $product = Product::factory()->create();
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 3, 'unit_cost' => '4']);
        $entry = DB::table('stock_entries')->first();
        $this->put(route('stock-entries.update', [$product, $entry->id]), ['origin' => 'purchase', 'quantity' => 0, 'unit_cost' => '4'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('stock_entries', ['id' => $entry->id, 'quantity' => 0, 'remaining_quantity' => 0]);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 0]);
    }
}
