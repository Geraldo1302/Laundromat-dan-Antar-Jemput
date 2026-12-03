<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** MODUL III/VI — unggah bukti pembayaran (hanya gambar, maks 2 MB, hanya pemilik pesanan). */
class PaymentProofRequest extends FormRequest
{
    public function authorize(): bool
    {
        $order = $this->route('order');

        return $order !== null && ($this->user()?->can('pay', $order) ?? false);
    }

    /** Bila form lama tidak mengirim metode, pakai metode yang tersimpan pada pesanan. */
    protected function prepareForValidation(): void
    {
        $order = $this->route('order');

        if (! $this->filled('payment_method') && $order?->payment_method) {
            $this->merge(['payment_method' => $order->payment_method->value]);
        }
    }

    public function rules(): array
    {
        return [
            'payment_method' => ['required', 'in:cod,transfer,qris'],
            'payment_bank' => ['nullable', 'required_if:payment_method,transfer', 'in:'.implode(',', array_keys(config('washgo.payment_banks')))],
            'payment_proof' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'payment_bank.required_if' => 'Pilih bank tujuan transfer (BRI, BNI, Mandiri, atau BCA).',
            'payment_method.required' => 'Pilih metode pembayaran (COD, Transfer, atau QRIS).',
            'payment_method.in' => 'Metode pembayaran tidak valid.',
            'payment_bank.in' => 'Bank tujuan transfer tidak valid.',
            'payment_proof.uploaded' => 'Gambar gagal diunggah. Pastikan ukuran maksimal 2 MB (cek juga batas upload_max_filesize di PHP).',
            'payment_proof.file' => 'Bukti pembayaran harus berupa file.',
            'payment_proof.required' => 'Bukti pembayaran wajib diunggah untuk dikonfirmasi petugas.',
            'payment_proof.image' => 'Bukti pembayaran harus berupa gambar.',
            'payment_proof.mimes' => 'Format harus JPG, JPEG, PNG, atau WEBP.',
            'payment_proof.max' => 'Ukuran maksimal 2 MB.',
        ];
    }
}
