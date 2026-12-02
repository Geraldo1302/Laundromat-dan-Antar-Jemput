<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** MODUL III/VI — foto bukti penerimaan cucian (wajib), hanya oleh kurir yang ditugaskan. */
class DeliveryProofRequest extends FormRequest
{
    public function authorize(): bool
    {
        $order = $this->route('order');

        return $order !== null && ($this->user()?->can('courierTask', $order) ?? false);
    }

    public function rules(): array
    {
        return [
            'delivery_proof' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    public function messages(): array
    {
        return [
            'delivery_proof.required' => 'Foto bukti penerimaan wajib diunggah sebelum pengantaran dikonfirmasi.',
            'delivery_proof.image' => 'Bukti penerimaan harus berupa foto.',
            'delivery_proof.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'delivery_proof.max' => 'Ukuran foto maksimal 4 MB.',
            'delivery_proof.uploaded' => 'Foto gagal diunggah. Pastikan ukuran maksimal 4 MB.',
        ];
    }
}
