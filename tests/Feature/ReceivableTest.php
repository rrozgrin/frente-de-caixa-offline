<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReceivableTest extends TestCase
{
    use RefreshDatabase;

    public function test_due_dates_automatic_settlement_and_net_amount(): void
    {
        $this->travelTo(now()->setTimezone('UTC')->setDate(2026, 6, 5)->setTime(15, 0));
        $product = Product::factory()->create(['price_cents' => 1000]);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 4, 'unit_cost' => '4']);
        DB::table('payment_methods')->where('code', 'credit')->update(['fee_basis_points' => 250]);
        foreach (['pix', 'debit', 'credit', 'cash'] as $method) {
            $this->post(route('cash-sessions.store'), ['amount' => '0']);
            $this->post(route('sales.store'));
            $sale = Sale::where('status', 'open')->firstOrFail();
            $this->putJson(route('sales.items.update', [$sale, $product]), ['quantity' => 1])->assertOk();
            $this->post(route('sales.finalize', $sale), ['payment_method' => $method, 'received_amount' => '10'])->assertSessionHasNoErrors();
        }
        $this->assertDatabaseCount('receivables', 3);
        $rows = DB::table('receivables')->join('sale_payments', 'sale_payments.id', '=', 'receivables.sale_payment_id')->select('receivables.*', 'sale_payments.payment_method_name')->get()->keyBy('payment_method_name');
        $this->assertSame('2026-06-05', $rows['PIX']->due_on);
        $this->assertSame('automatic', $rows['PIX']->settlement_type);
        $this->assertSame('2026-06-08', $rows['Cartão de débito']->due_on);
        $this->assertNull($rows['Cartão de débito']->received_on);
        $this->assertSame('2026-07-05', $rows['Cartão de crédito']->due_on);
        $this->get(route('receivables.index'))->assertSee('Valor líquido pendente: R$ 19,75');
        $this->travelTo(now()->setTimezone('UTC')->setDate(2026, 6, 8)->setTime(15, 0));
        $this->get(route('receivables.check'))->assertNoContent();
        $this->assertDatabaseHas('receivables', ['id' => $rows['Cartão de débito']->id, 'received_on' => '2026-06-08', 'settlement_type' => 'automatic']);
        $this->assertDatabaseHas('receivables', ['id' => $rows['Cartão de crédito']->id, 'received_on' => null]);
    }

    public function test_manual_settlement_and_configured_terms_apply_only_to_new_sales(): void
    {
        $this->travelTo(now()->setTimezone('UTC')->setDate(2026, 6, 5)->setTime(15, 0));
        $product = Product::factory()->create(['price_cents' => 1000]);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 2, 'unit_cost' => '4']);
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $sale = Sale::where('status', 'open')->firstOrFail();
        $this->putJson(route('sales.items.update', [$sale, $product]), ['quantity' => 1]);
        $this->post(route('sales.finalize', $sale), ['payment_method' => 'credit']);
        $old = DB::table('receivables')->first();
        $this->put(route('receivables.terms'), ['terms' => ['pix' => ['days' => 0, 'day_type' => 'calendar'], 'debit' => ['days' => 1, 'day_type' => 'business'], 'credit' => ['days' => 2, 'day_type' => 'calendar']]])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('receivables', ['id' => $old->id, 'due_on' => '2026-07-05']);
        $this->post(route('receivables.settle', $old->id), ['received_on' => '2026-06-06'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('receivables', ['id' => $old->id, 'received_on' => '2026-06-06', 'settlement_type' => 'manual']);
        $this->post(route('receivables.settle', $old->id), ['received_on' => '2026-06-07'])->assertSessionHasErrors('receivable');
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $sale = Sale::where('status', 'open')->firstOrFail();
        $this->putJson(route('sales.items.update', [$sale, $product]), ['quantity' => 1]);
        $this->post(route('sales.finalize', $sale), ['payment_method' => 'credit']);
        $this->assertDatabaseHas('receivables', ['due_on' => '2026-06-07', 'received_on' => null]);
    }

    public function test_older_sales_are_backfilled_using_default_terms_without_duplicates(): void
    {
        $this->travelTo(now()->setTimezone('UTC')->setDate(2026, 6, 5)->setTime(15, 0));
        $product = Product::factory()->create(['price_cents' => 1000]);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 1, 'unit_cost' => '4']);
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $sale = Sale::where('status', 'open')->firstOrFail();
        $this->putJson(route('sales.items.update', [$sale, $product]), ['quantity' => 1]);
        $this->post(route('sales.finalize', $sale), ['payment_method' => 'credit']);
        DB::table('receivables')->delete();
        $this->travelTo(now()->setTimezone('UTC')->setDate(2026, 8, 1)->setTime(15, 0));
        $migration = require database_path('migrations/2026_12_13_212426_populate_historical_receivables.php');
        $migration->up();
        $migration->up();
        $this->assertDatabaseCount('receivables', 1);
        $this->assertDatabaseHas('receivables', ['due_on' => '2026-07-05', 'received_on' => '2026-07-05', 'settlement_type' => 'automatic']);
    }

    public function test_automatic_receipt_can_be_marked_pending_and_manually_settled(): void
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
        $this->assertSame('automatic', $receivable->settlement_type);
        $this->post(route('receivables.pending', $receivable->id))->assertSessionHasNoErrors();
        $this->get(route('receivables.check'))->assertNoContent();
        $this->assertDatabaseHas('receivables', ['id' => $receivable->id, 'received_on' => null, 'automatic_suspended' => 1]);
        $this->get(route('receivables.index'))->assertSee('Baixa automática suspensa para este recebimento.')->assertSee('Valor líquido pendente: R$ 10,00');
        $this->post(route('receivables.settle', $receivable->id), ['received_on' => '2026-06-06'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('receivables', ['id' => $receivable->id, 'received_on' => '2026-06-06', 'settlement_type' => 'manual']);
    }

    public function test_automatic_settlement_can_be_reenabled_for_overdue_receivable(): void
    {
        $product = Product::factory()->create(['price_cents' => 1000]);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 1, 'unit_cost' => '4']);
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $sale = Sale::where('status', 'open')->firstOrFail();
        $this->putJson(route('sales.items.update', [$sale, $product]), ['quantity' => 1]);
        $this->post(route('sales.finalize', $sale), ['payment_method' => 'pix']);
        $receivable = DB::table('receivables')->first();
        $this->post(route('receivables.pending', $receivable->id))->assertSessionHasNoErrors();
        $this->post(route('receivables.resume-automatic', $receivable->id))->assertSessionHasNoErrors();
        $this->get(route('receivables.check'))->assertNoContent();
        $this->assertDatabaseHas('receivables', ['id' => $receivable->id, 'received_on' => $receivable->due_on, 'automatic_suspended' => 0, 'settlement_type' => 'automatic']);
    }
}
