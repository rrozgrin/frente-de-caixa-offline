<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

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
