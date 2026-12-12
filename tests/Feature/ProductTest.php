<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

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
