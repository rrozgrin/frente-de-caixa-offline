<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SettleExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'paid_on' => ['required', 'date_format:Y-m-d'],
            'payment_method' => ['required', Rule::in(['cash', 'pix', 'debit', 'credit'])],
            'register_cash_movement' => ['nullable', 'boolean', 'prohibited_unless:payment_method,cash'],
            'linked_movement' => ['nullable', 'integer', 'min:1', 'prohibited_unless:payment_method,cash'],
        ];
    }
}
