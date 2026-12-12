<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePaymentFeesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rule = ['required', 'regex:/^(?:[0-9]{1,2}(?:[,.][0-9]{1,2})?|100(?:[,.]0{1,2})?)$/'];

        return [
            'fees' => ['required', 'array:cash,pix,debit,credit'],
            'fees.cash' => $rule,
            'fees.pix' => $rule,
            'fees.debit' => $rule,
            'fees.credit' => $rule,
        ];
    }
}
