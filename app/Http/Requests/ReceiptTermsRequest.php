<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReceiptTermsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = ['terms' => ['required', 'array:pix,debit,credit']];
        foreach (['pix', 'debit', 'credit'] as $code) {
            $rules['terms.'.$code] = ['required', 'array:days,day_type'];
            $rules['terms.'.$code.'.days'] = ['required', 'integer', 'min:0', 'max:3650'];
            $rules['terms.'.$code.'.day_type'] = ['required', Rule::in(['calendar', 'business'])];
        }

        return $rules;
    }
}
