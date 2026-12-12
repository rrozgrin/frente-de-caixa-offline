<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CashAmountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['amount' => ['required', 'regex:/^[0-9]{1,9}([,.][0-9]{1,2})?$/']];
    }

    public function amountCents(): int
    {
        $parts = explode('.', str_replace(',', '.', $this->validated('amount')));

        return (int) $parts[0] * 100 + (int) str_pad($parts[1] ?? '', 2, '0');
    }
}
