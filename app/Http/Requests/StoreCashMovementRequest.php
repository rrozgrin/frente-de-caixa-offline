<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCashMovementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['deposit', 'withdrawal'])],
            'operation_key' => ['required', 'uuid'],
            'movement_amount' => ['required', 'regex:/^[0-9]{1,9}([,.][0-9]{1,2})?$/', 'not_regex:/^0+([,.]0{1,2})?$/'],
            'description' => ['required', 'string', 'max:255'],
        ];
    }

    public function amountCents(): int
    {
        $parts = explode('.', str_replace(',', '.', $this->validated('movement_amount')));

        return (int) $parts[0] * 100 + (int) str_pad($parts[1] ?? '', 2, '0');
    }
}
