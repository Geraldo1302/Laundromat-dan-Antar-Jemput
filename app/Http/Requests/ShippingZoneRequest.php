<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ShippingZoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('shipping_zones', 'name')->ignore($this->route('zone'))],
            'description' => ['nullable', 'string', 'max:255'],
            'fee' => ['required', 'integer', 'min:0', 'max:500000'],
            'is_active' => ['boolean'],
        ];
    }
}
