<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SettleReceivableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['received_on' => ['required', 'date_format:Y-m-d']];
    }
}
