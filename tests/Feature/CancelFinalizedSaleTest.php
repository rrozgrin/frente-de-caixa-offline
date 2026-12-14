<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CancelFinalizedSaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_cancel_returns_fifo_stock_and_removes_payment_from_closed_cash(): void
    {
        $product = Product::factory()->create(['price_cents' => 1000]);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 2, 'unit_cost' => '4']);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 2, 'unit_cost' => '5']);
        $this->post(route('cash-sessions.store'), ['amount' => '50']);
        $cash = DB::table('cash_sessions')->first();
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $sale = Sale::where('status', 'open')->firstOrFail();
        $this->putJson(route('sales.items.update', [$sale, $product]), ['quantity' => 3]);
        $this->post(route('sales.finalize', $sale), ['payment_method' => 'cash', 'received_amount' => '30'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 1]);
        $this->post(route('cash-sessions.close', $cash->id), ['amount' => '80']);
        $this->post(route('sale-history.cancel', $sale), ['confirm' => '1'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('sales', ['id' => $sale->id, 'status' => 'canceled']);
        $this->assertNotNull($sale->fresh()->canceled_at);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 4]);
        $entries = DB::table('stock_entries')->orderBy('id')->get();
        $this->assertSame(2, $entries[0]->remaining_quantity);
        $this->assertSame(2, $entries[1]->remaining_quantity);
        $this->assertDatabaseHas('cash_sessions', ['id' => $cash->id, 'expected_cash_cents' => 5000, 'counted_cash_cents' => 8000]);
        $this->get(route('cash-sessions.show', $cash->id))->assertSee('Diferença (contado menos esperado): R$ 30,00');
        $this->post(route('sale-history.cancel', $sale), ['confirm' => '1'])->assertSessionHasErrors('sale');
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 4]);
    }

    public function test_canceled_card_sale_is_excluded_from_receivables_and_reports(): void
    {
        $this->travelTo(now()->setTimezone('UTC')->setDate(2026, 6, 5)->setTime(15, 0));
        $product = Product::factory()->create(['price_cents' => 1000]);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 1, 'unit_cost' => '4']);
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $sale = Sale::where('status', 'open')->firstOrFail();
        $this->putJson(route('sales.items.update', [$sale, $product]), ['quantity' => 1]);
        $this->post(route('sales.finalize', $sale), ['payment_method' => 'pix']);
        $receivable = DB::table('receivables')->first();
        $this->post(route('sale-history.cancel', $sale), ['confirm' => '1'])->assertSessionHasNoErrors();
        $this->get(route('receivables.index'))->assertDontSee('Venda nº '.$sale->id);
        $this->post(route('receivables.pending', $receivable->id))->assertSessionHasErrors('receivable');
        $this->get(route('reports.financial', ['start' => '2026-06-05', 'end' => '2026-06-05']))->assertSee('Vendas finalizadas: R$ 0,00');
        $this->get(route('reports.cash-flow', ['start' => '2026-06-05', 'end' => '2026-06-05']))->assertSee('Recebimentos líquidos de PIX e cartões: R$ 0,00');
    }

    public function test_confirmation_is_required_and_trigger_rejects_incomplete_allocation(): void
    {
        $product = Product::factory()->create(['price_cents' => 1000]);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 1, 'unit_cost' => '4']);
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $sale = Sale::where('status', 'open')->firstOrFail();
        $this->putJson(route('sales.items.update', [$sale, $product]), ['quantity' => 1]);
        $this->post(route('sales.finalize', $sale), ['payment_method' => 'pix']);
        $this->post(route('sale-history.cancel', $sale), [])->assertSessionHasErrors('confirm');
        DB::table('sale_item_allocations')->delete();
        try {
            DB::table('sales')->where('id', $sale->id)->update(['status' => 'canceled']);
            $this->fail('O gatilho deveria rejeitar a devolução sem alocação.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('sale_stock_allocation_invalid', $exception->getMessage());
        }
        $this->assertDatabaseHas('sales', ['id' => $sale->id, 'status' => 'finalized']);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 0]);
    }

    public function test_trigger_refuses_finalization_without_fifo_allocations(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 1]);
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $sale = Sale::where('status', 'open')->firstOrFail();
        $this->putJson(route('sales.items.update', [$sale, $product]), ['quantity' => 1]);
        try {
            DB::table('sales')->where('id', $sale->id)->update(['status' => 'finalized']);
            $this->fail('O gatilho deveria rejeitar a finalização sem alocações.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('sale_stock_invalid', $exception->getMessage());
        }
        $this->assertDatabaseHas('sales', ['id' => $sale->id, 'status' => 'open']);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 1]);
    }
}
