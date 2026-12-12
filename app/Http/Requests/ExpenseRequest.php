<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'description' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
            'amount' => ['required', 'regex:/^[0-9]{1,9}([,.][0-9]{1,2})?$/'],
            'expense_date' => ['required', 'date_format:Y-m-d'],
        ];
    }

    public function expenseData(): array
    {
        $data = $this->validated();
        $parts = explode('.', str_replace(',', '.', $data['amount']));
        $data['amount_cents'] = (int) $parts[0] * 100 + (int) str_pad($parts[1] ?? '', 2, '0');
        unset($data['amount']);

        return $data;
    }
}
