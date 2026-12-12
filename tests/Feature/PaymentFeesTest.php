<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentFeesTest extends TestCase
{
    use RefreshDatabase;

    public function test_fees_can_be_saved_and_displayed_as_percentages(): void
    {
        $this->put(route('payment-methods.update'), ['fees' => ['cash' => '0', 'pix' => '0,50', 'debit' => '2,35', 'credit' => '3.99']])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('payment_methods', ['code' => 'debit', 'fee_basis_points' => 235]);
        $this->assertDatabaseHas('payment_methods', ['code' => 'credit', 'fee_basis_points' => 399]);
        $this->get(route('payment-methods.index'))->assertOk()->assertSee('2,35')->assertSee('3,99');
    }

    public function test_invalid_rates_are_rejected_without_saving_any_changes(): void
    {
        $this->put(route('payment-methods.update'), ['fees' => ['cash' => '1', 'pix' => '0', 'debit' => '100,01', 'credit' => '-1']])->assertSessionHasErrors(['fees.debit', 'fees.credit']);
        $this->assertDatabaseHas('payment_methods', ['code' => 'cash', 'fee_basis_points' => 0]);
        $this->put(route('payment-methods.update'), ['fees' => ['cash' => '0']])->assertSessionHasErrors(['fees.pix', 'fees.debit', 'fees.credit']);
    }
}
