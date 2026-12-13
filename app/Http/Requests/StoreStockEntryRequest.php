<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStockEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'origin' => ['required', Rule::in(['purchase', 'production'])],
            'quantity' => ['required', 'integer', $this->routeIs('stock-entries.update') ? 'min:0' : 'min:1', 'max:1000000'],
            'unit_cost' => ['required', 'regex:/^[0-9]{1,7}([,.][0-9]{1,2})?$/'],
        ];
    }
}
