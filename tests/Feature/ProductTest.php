<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_modal_keeps_values_and_reopens_after_validation_error(): void
    {
        $product = Product::factory()->create(['name' => 'Carne', 'price_cents' => 1000]);
        $data = ['editing_product_id' => $product->id, 'name' => 'Carne alterada', 'price' => '-1', 'active' => '1', 'display_order' => '0'];
        $this->from(route('products.index'))->put(route('products.update', $product), $data)
            ->assertRedirect(route('products.index'))->assertSessionHasErrors('price');
        $this->get(route('products.index'))->assertOk()
            ->assertSee('data-product-dialog="'.$product->id.'" data-reopen="1"', false)
            ->assertSee('Carne alterada');
        $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'Carne', 'price_cents' => 1000]);

        $data['price'] = '12,50';
        $this->put(route('products.update', $product), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'Carne alterada', 'price_cents' => 1250]);
    }

    public function test_listing_uses_next_fifo_cost_and_shows_unit_gross_profit(): void
    {
        $product = Product::factory()->create(['price_cents' => 1000]);
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 1, 'unit_cost' => '4'])->assertSessionHasNoErrors();
        $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 1, 'unit_cost' => '5'])->assertSessionHasNoErrors();

        $this->get(route('products.index'))->assertOk()->assertSee('R$ 4,00')->assertSee('R$ 6,00')->assertSee('60,00%');
        $this->post(route('stock-losses.store', $product), ['quantity' => 1, 'reason' => 'Perda'])->assertSessionHasNoErrors();
        $this->get(route('products.index'))->assertOk()->assertSee('R$ 5,00')->assertSee('50,00%')->assertDontSee('60,00%');
        $this->post(route('stock-losses.store', $product), ['quantity' => 1, 'reason' => 'Perda'])->assertSessionHasNoErrors();
        $this->get(route('products.index'))->assertOk()->assertSee('R$ 5,00')->assertSee('50,00%');
    }

    public function test_profit_handles_missing_cost_zero_values_and_sales_below_cost(): void
    {
        $unknown = Product::factory()->create(['name' => 'Sem custo', 'price_cents' => 1000]);
        $free = Product::factory()->create(['name' => 'Gratuito', 'price_cents' => 0]);
        $loss = Product::factory()->create(['name' => 'Abaixo do custo', 'price_cents' => 400]);
        $zeroCost = Product::factory()->create(['name' => 'Custo zero', 'price_cents' => 1000]);
        foreach ([[$free, '2'], [$loss, '5'], [$zeroCost, '0']] as [$product, $cost]) {
            $this->post(route('stock-entries.store', $product), ['origin' => 'purchase', 'quantity' => 1, 'unit_cost' => $cost])->assertSessionHasNoErrors();
        }

        $this->get(route('products.index', ['search' => $unknown->name]))->assertOk()->assertSee('—')->assertDontSee('%</td>', false);
        $this->get(route('products.index', ['search' => $free->name]))->assertOk()->assertSee('- R$ 2,00')->assertDontSee('%</td>', false);
        $this->get(route('products.index', ['search' => $loss->name]))->assertOk()->assertSee('- R$ 1,00')->assertSee('-25,00%');
        $this->get(route('products.index', ['search' => $zeroCost->name]))->assertOk()->assertSee('R$ 0,00')->assertSee('100,00%');
    }

    public function test_search_finds_name_internal_code_and_barcode(): void
    {
        Product::factory()->create(['name' => 'Carne', 'internal_code' => '001', 'barcode' => '789123']);
        Product::factory()->create(['name' => 'Queijo', 'internal_code' => '002', 'barcode' => '789456']);

        foreach (['Carn', '001', '789123'] as $search) {
            $this->get(route('products.index', ['search' => $search]))
                ->assertOk()->assertSee('Carne')->assertDontSee('Queijo');
        }

        $this->get(route('products.index', ['search' => '%']))
            ->assertOk()->assertSee('Nenhum produto encontrado.');
    }

    public function test_internal_code_is_optional_unique_and_can_be_kept_on_edit(): void
    {
        $data = ['name' => 'Carne', 'internal_code' => '001', 'price' => '8,50', 'active' => '1', 'display_order' => '0'];
        $this->post(route('products.store'), $data)->assertSessionHasNoErrors();
        $product = Product::firstOrFail();
        $this->assertSame('001', $product->internal_code);
        $this->put(route('products.update', $product), $data)->assertSessionHasNoErrors();
        $this->post(route('products.store'), $data)->assertSessionHasErrors('internal_code');

        $data['internal_code'] = '';
        $this->post(route('products.store'), $data)->assertSessionHasNoErrors();
        $this->post(route('products.store'), $data)->assertSessionHasNoErrors();
        $this->get(route('products.index'))->assertSee('001');
        $this->assertDatabaseCount('products', 3);
    }

    public function test_product_can_be_created_and_updated(): void
    {
        $data = ['name' => 'Carne', 'barcode' => '00123', 'price' => '8,50', 'active' => '1', 'display_order' => '2'];
        $this->post(route('products.store'), $data)->assertRedirect(route('products.index'));
        $this->assertDatabaseHas('products', ['name' => 'Carne', 'barcode' => '00123', 'price_cents' => 850]);
        $product = Product::firstOrFail();
        $data['price'] = '10,25';
        $data['active'] = '0';
        $this->put(route('products.update', $product), $data)->assertRedirect(route('products.index'));
        $this->assertDatabaseHas('products', ['id' => $product->id, 'price_cents' => 1025, 'active' => 0]);
    }

    public function test_invalid_price_and_duplicate_barcode_are_rejected(): void
    {
        $data = ['name' => 'Carne', 'barcode' => '00123', 'price' => '8,50', 'active' => '1', 'display_order' => '0'];
        $this->post(route('products.store'), $data)->assertSessionHasNoErrors();
        $data['price'] = '-1';
        $this->post(route('products.store'), $data)->assertSessionHasErrors(['barcode', 'price']);
        $this->assertDatabaseCount('products', 1);
    }
}
