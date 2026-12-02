<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** MODUL III — rating 1-5 dan ulasan opsional. */
class ReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isCustomer();
    }

    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return ['rating.required' => 'Pilih rating bintang 1 sampai 5.', 'rating.between' => 'Rating harus 1 sampai 5.'];
    }
}
