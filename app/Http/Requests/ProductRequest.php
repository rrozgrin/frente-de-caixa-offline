<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'internal_code' => ['nullable', 'string', 'max:64', Rule::unique('products', 'internal_code')->ignore($this->route('product'))],
            'barcode' => ['nullable', 'string', 'max:255', Rule::unique('products', 'barcode')->ignore($this->route('product'))],
            'price' => ['required', 'regex:/^[0-9]{1,7}([,.][0-9]{1,2})?$/'],
            'active' => ['required', 'boolean'],
            'display_order' => ['required', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    public function productData(): array
    {
        $data = $this->validated();
        $parts = explode('.', str_replace(',', '.', $data['price']));
        $data['price_cents'] = ((int) $parts[0] * 100) + (int) str_pad($parts[1] ?? '', 2, '0');
        unset($data['price']);

        return $data;
    }
}
