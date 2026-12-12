<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FinancialReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'start' => ['required_with:end', 'nullable', 'date_format:Y-m-d'],
            'end' => ['required_with:start', 'nullable', 'date_format:Y-m-d', 'after_or_equal:start'],
        ];
    }
}
