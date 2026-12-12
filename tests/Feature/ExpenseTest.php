<?php

namespace Tests\Feature;

use App\Models\Expense;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpenseTest extends TestCase
{
    use RefreshDatabase;

    public function test_expense_can_be_recorded_listed_and_corrected(): void
    {
        $data = ['description' => 'Conta de luz', 'notes' => 'Referente a maio', 'amount' => '125,50', 'expense_date' => '2026-06-02'];
        $this->post(route('expenses.store'), $data)->assertRedirect(route('expenses.index'))->assertSessionHasNoErrors();
        $expense = Expense::firstOrFail();
        $this->assertDatabaseHas('expenses', ['id' => $expense->id, 'amount_cents' => 12550, 'notes' => 'Referente a maio', 'expense_date' => '2026-06-02']);
        $this->get(route('expenses.index'))->assertOk()->assertSee('Conta de luz')->assertSee('125,50')->assertSee('Referente a maio');
        $data['amount'] = '130,25';
        $this->put(route('expenses.update', $expense), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('expenses', ['id' => $expense->id, 'amount_cents' => 13025]);
    }

    public function test_invalid_data_is_rejected_without_persisting_an_expense(): void
    {
        $this->post(route('expenses.store'), ['description' => '', 'amount' => '-1', 'expense_date' => '2026-02-30'])
            ->assertSessionHasErrors(['description', 'amount', 'expense_date']);
        $this->assertDatabaseCount('expenses', 0);
    }

    public function test_notes_are_optional_and_can_be_cleared(): void
    {
        $data = ['description' => 'Água', 'amount' => '30,00', 'expense_date' => '2026-06-02'];
        $this->post(route('expenses.store'), $data)->assertSessionHasNoErrors();
        $expense = Expense::firstOrFail();
        $this->assertNull($expense->notes);
        $data['notes'] = 'Observação';
        $this->put(route('expenses.update', $expense), $data)->assertSessionHasNoErrors();
        $data['notes'] = '';
        $this->put(route('expenses.update', $expense), $data)->assertSessionHasNoErrors();
        $this->assertNull($expense->fresh()->notes);
    }
}
