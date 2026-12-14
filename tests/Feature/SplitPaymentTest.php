<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SplitPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_split_payment_records_each_part_change_fee_and_receivable(): void
    {
        $product = Product::factory()->create(['price_cents' => 5000]);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 2, 'unit_cost' => '20']);
        DB::table('payment_methods')->where('code', 'pix')->update(['fee_basis_points' => 200]);
        $this->post(route('cash-sessions.store'), ['amount' => '50']);
        $cash = DB::table('cash_sessions')->first();
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $sale = Sale::firstOrFail();
        $this->putJson(route('sales.items.update', [$sale, $product]), ['quantity' => 1])->assertOk();
        $payments = [
            ['payment_method' => 'cash', 'amount' => '20,00', 'received_amount' => '30,00'],
            ['payment_method' => 'pix', 'amount' => '30,00'],
        ];

        $this->post(route('sales.finalize', $sale), ['payments' => $payments])
            ->assertSessionHasNoErrors()->assertSessionHas('status', 'Venda finalizada. Troco: R$ 10,00.');

        $this->assertDatabaseHas('sales', ['id' => $sale->id, 'status' => 'finalized', 'total_cents' => 5000, 'cash_session_id' => $cash->id]);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 1]);
        $this->assertDatabaseHas('sale_payments', ['sale_id' => $sale->id, 'amount_cents' => 2000, 'received_amount_cents' => 3000, 'change_amount_cents' => 1000]);
        $this->assertDatabaseHas('sale_payments', ['sale_id' => $sale->id, 'amount_cents' => 3000, 'fee_cents' => 60, 'received_amount_cents' => null]);
        $this->assertDatabaseCount('receivables', 1);
        $this->post(route('sales.finalize', $sale), ['payments' => $payments])->assertSessionHasErrors('sale');
        $this->assertDatabaseCount('sale_payments', 2);
        $this->post(route('cash-sessions.close', $cash->id), ['amount' => '70'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('cash_sessions', ['id' => $cash->id, 'expected_cash_cents' => 7000]);
        $this->post(route('sale-history.cancel', $sale), ['confirm' => '1'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 2]);
        $this->assertDatabaseHas('cash_sessions', ['id' => $cash->id, 'expected_cash_cents' => 5000]);
        $this->get(route('receivables.index'))->assertDontSee('Venda nº '.$sale->id);
    }

    public function test_invalid_split_amounts_leave_sale_and_stock_unchanged(): void
    {
        $product = Product::factory()->create(['price_cents' => 5000]);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 1, 'unit_cost' => '20']);
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $sale = Sale::firstOrFail();
        $this->putJson(route('sales.items.update', [$sale, $product]), ['quantity' => 1]);

        foreach (['29,99', '30,01', ''] as $pixAmount) {
            $this->post(route('sales.finalize', $sale), ['payments' => [
                ['payment_method' => 'cash', 'amount' => '20', 'received_amount' => '20'],
                ['payment_method' => 'pix', 'amount' => $pixAmount],
            ]])->assertSessionHasErrors('payments');
        }
        $this->post(route('sales.finalize', $sale), ['payments' => [
            ['payment_method' => 'cash', 'amount' => '20', 'received_amount' => '19'],
            ['payment_method' => 'pix', 'amount' => '30'],
        ]])->assertSessionHasErrors('received_amount');
        $this->post(route('sales.finalize', $sale), ['payments' => [
            ['payment_method' => 'pix', 'amount' => '20', 'fee_cents' => 0],
            ['payment_method' => 'credit', 'amount' => '30'],
        ]])->assertSessionHasErrors('payments.0');

        $this->assertDatabaseHas('sales', ['id' => $sale->id, 'status' => 'open']);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 1]);
        $this->assertDatabaseCount('sale_payments', 0);
        $this->assertDatabaseCount('sale_item_allocations', 0);
        $this->assertDatabaseCount('receivables', 0);
    }

    public function test_repeated_card_method_creates_receivable_and_rounded_fee_for_each_part(): void
    {
        $product = Product::factory()->create(['price_cents' => 100]);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 1, 'unit_cost' => '0,50']);
        DB::table('payment_methods')->where('code', 'credit')->update(['fee_basis_points' => 100]);
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $sale = Sale::firstOrFail();
        $this->putJson(route('sales.items.update', [$sale, $product]), ['quantity' => 1]);

        $this->post(route('sales.finalize', $sale), ['payments' => [
            ['payment_method' => 'credit', 'amount' => '0,50'],
            ['payment_method' => 'credit', 'amount' => '0,50'],
        ]])->assertSessionHasNoErrors();

        $this->assertSame(2, DB::table('sale_payments')->where('sale_id', $sale->id)->where('amount_cents', 50)->where('fee_cents', 1)->count());
        $this->assertDatabaseCount('receivables', 2);
    }

    public function test_payment_drawer_restores_parts_after_server_rejects_total(): void
    {
        $product = Product::factory()->create(['price_cents' => 5000, 'stock_quantity' => 1]);
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $sale = Sale::firstOrFail();
        $this->putJson(route('sales.items.update', [$sale, $product]), ['quantity' => 1])->assertOk();

        $this->from(route('sales.index'))->post(route('sales.finalize', $sale), ['payments' => [
            ['payment_method' => 'cash', 'amount' => '20,00', 'received_amount' => '25,00'],
            ['payment_method' => 'pix', 'amount' => '29,00'],
        ]])->assertRedirect(route('sales.index'))->assertSessionHasErrors('payments');

        $this->get(route('sales.index'))->assertOk()
            ->assertSee('data-reopen="1"', false)
            ->assertSee('data-method="cash" data-amount="20,00" data-received="25,00"', false)
            ->assertSee('data-method="pix" data-amount="29,00"', false);
        $this->assertDatabaseHas('sales', ['id' => $sale->id, 'status' => 'open']);
        $this->assertDatabaseCount('sale_payments', 0);
    }
}
