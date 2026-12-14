<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RequestSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function enableCsrfProtection(): void
    {
        $this->app->bind(PreventRequestForgery::class, fn ($app) => new class($app, $app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests()
            {
                return false;
            }
        });
    }

    public function test_csrf_is_enforced_for_sale_opening(): void
    {
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->enableCsrfProtection();
        $token = str_repeat('a', 40);
        $this->withSession(['_token' => $token])->post(route('sales.store'))->assertStatus(419);
        $this->assertDatabaseCount('sales', 0);
        $this->withSession(['_token' => $token])->post(route('sales.store'), ['_token' => str_repeat('b', 40)])->assertStatus(419);
        $this->assertDatabaseCount('sales', 0);
        $this->withSession(['_token' => $token])->post(route('sales.store'), ['_token' => $token])->assertRedirect(route('sales.index'));
        $this->assertDatabaseHas('sales', ['status' => 'open']);
    }

    public function test_csrf_header_protects_asynchronous_item_changes(): void
    {
        $product = Product::factory()->create(['price_cents' => 850, 'stock_quantity' => 3]);
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $sale = Sale::where('status', 'open')->firstOrFail();
        $this->enableCsrfProtection();
        $token = str_repeat('c', 40);
        $url = route('sales.items.update', [$sale, $product]);
        $this->withSession(['_token' => $token])->putJson($url, ['quantity' => 1])->assertStatus(419);
        $this->assertDatabaseCount('sale_items', 0);
        $this->withSession(['_token' => $token])->withHeader('X-CSRF-TOKEN', $token)->putJson($url, ['quantity' => 1])->assertOk();
        $this->assertDatabaseHas('sale_items', ['sale_id' => $sale->id, 'quantity' => 1]);
    }

    public function test_client_supplied_prices_and_totals_do_not_change_sale_values(): void
    {
        $product = Product::factory()->create(['price_cents' => 850, 'stock_quantity' => 3]);
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $sale = Sale::where('status', 'open')->firstOrFail();
        $this->putJson(route('sales.items.update', [$sale, $product]), ['quantity' => 2, 'unit_price_cents' => 1, 'total_cents' => 1, 'status' => 'finalized'])
            ->assertOk()->assertJsonPath('total_cents', 1700);
        $this->assertDatabaseHas('sales', ['id' => $sale->id, 'status' => 'open', 'total_cents' => 1700]);
        $this->assertDatabaseHas('sale_items', ['sale_id' => $sale->id, 'unit_price_cents' => 850, 'quantity' => 2]);
    }

    public function test_product_names_are_escaped_on_sale_screen(): void
    {
        Product::factory()->create(['name' => '<script>alert(1)</script>', 'stock_quantity' => 1]);
        $this->post(route('cash-sessions.store'), ['amount' => '0']);
        $this->post(route('sales.store'));
        $this->get(route('sales.index'))->assertOk()->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
    }
}
