<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** MODUL III — alamat pelanggan; koordinat wajib dipilih lewat peta. */
class AddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isCustomer();
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_default' => $this->boolean('is_default')]);
    }

    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'min:2', 'max:50'],
            'address' => ['required', 'string', 'min:10', 'max:500'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'is_default' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'latitude.required' => 'Pilih titik lokasi pada peta terlebih dahulu.',
            'longitude.required' => 'Pilih titik lokasi pada peta terlebih dahulu.',
        ];
    }

    public function attributes(): array
    {
        return ['label' => 'nama alamat', 'address' => 'alamat lengkap'];
    }
}
