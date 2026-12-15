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

    protected function prepareForValidation(): void
    {
        if (! $this->has('payments') && $this->has('payment_method')) {
            $this->merge(['payments' => [[
                'payment_method' => $this->input('payment_method'),
                'amount' => null,
                'received_amount' => $this->input('received_amount'),
            ]]]);
        }
    }

    public function rules(): array
    {
        $money = ['nullable', 'regex:/^[0-9]{1,10}([,.][0-9]{1,2})?$/'];

        return [
            'payments' => ['required', 'array', 'min:1'],
            'payments.*' => ['required', 'array:payment_method,amount,received_amount'],
            'payments.*.payment_method' => ['required', Rule::in(['cash', 'pix', 'debit', 'credit'])],
            'payments.*.amount' => $money,
            'payments.*.received_amount' => $money,
            'sale_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.now(config('app.report_timezone'))->toDateString()],
        ];
    }
}
