<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FinalizeSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'payment_method' => ['required', Rule::in(['cash', 'pix', 'debit', 'credit'])],
            'received_amount' => ['exclude_unless:payment_method,cash', 'required', 'regex:/^[0-9]{1,10}([,.][0-9]{1,2})?$/'],
        ];
    }
}
