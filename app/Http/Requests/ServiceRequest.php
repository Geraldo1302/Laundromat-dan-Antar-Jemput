<?php

namespace App\Http\Requests;

use App\Enums\ServiceUnit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        // Checkbox HTML tidak mengirim apa-apa saat tidak dicentang.
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    public function rules(): array
    {
        $service = $this->route('service');

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('services', 'name')->ignore($service)],
            'unit' => ['required', Rule::enum(ServiceUnit::class)],
            'price' => ['required', 'integer', 'min:1000', 'max:10000000'],
            'estimated_hours' => ['required', 'integer', 'min:1', 'max:720'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
        ];
    }
}
