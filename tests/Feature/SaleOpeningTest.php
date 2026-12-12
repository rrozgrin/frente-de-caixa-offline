<?php

namespace Tests\Feature;

use App\Models\Sale;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SaleOpeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_open_sale_is_recovered_and_repeated_opening_does_not_duplicate_it(): void
    {
        $this->post(route('sales.store'))->assertRedirect(route('sales.index'));
        $sale = Sale::firstOrFail();
        $this->post(route('sales.store'))->assertRedirect(route('sales.index'));
        $this->assertDatabaseCount('sales', 1);
        $this->get(route('sales.index'))->assertOk()->assertSee('Venda nº '.$sale->id.' aberta.');
    }

    public function test_database_rejects_multiple_open_sales(): void
    {
        $this->post(route('sales.store'));
        $this->expectException(QueryException::class);
        DB::table('sales')->insert(['status' => 'open', 'total_cents' => 0]);
    }

    public function test_cancel_closes_sale_and_allows_a_new_sale(): void
    {
        $this->post(route('sales.store'));
        $sale = Sale::firstOrFail();
        $this->post(route('sales.cancel', $sale))->assertRedirect();
        $this->assertDatabaseHas('sales', ['id' => $sale->id, 'status' => 'canceled']);
        $this->assertNotNull($sale->fresh()->canceled_at);
        $this->post(route('sales.cancel', $sale))->assertSessionHas('status', 'Esta venda já foi encerrada.');
        $this->post(route('sales.store'));
        $this->assertDatabaseCount('sales', 2);
        $this->assertSame(1, Sale::where('status', 'open')->count());
    }
}
