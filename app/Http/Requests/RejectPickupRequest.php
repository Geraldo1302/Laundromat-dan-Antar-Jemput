<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Alasan kurir menolak tugas penjemputan (wajib diisi). */
class RejectPickupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // otorisasi lewat Gate courierTask di controller
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['reason' => trim((string) $this->input('reason'))]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'reason.required' => 'Alasan penolakan wajib diisi agar admin tahu alasannya.',
            'reason.min' => 'Alasan penolakan minimal 5 karakter.',
            'reason.max' => 'Alasan penolakan maksimal 255 karakter.',
        ];
    }
}
