<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaleHistoryFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'start' => ['nullable', 'date_format:Y-m-d'],
            'end' => array_filter(['nullable', 'date_format:Y-m-d', $this->filled('start') ? 'after_or_equal:start' : null]),
            'number' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
