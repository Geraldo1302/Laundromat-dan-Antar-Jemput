<?php

namespace App\Http\Requests;

use App\Http\Requests\Auth\CourierRegisterRequest;
use Illuminate\Validation\Rule;

/**
 * Kurir yang sudah punya akun (mis. dibuat admin) melengkapi / memperbarui data SOP:
 * aturan sama dengan pendaftaran kurir, tanpa data akun (nama, email, password).
 */
class CompleteCourierProfileRequest extends CourierRegisterRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isCourier() ?? false;
    }

    public function rules(): array
    {
        $rules = parent::rules();
        $me = $this->user();

        unset($rules['name'], $rules['email'], $rules['password'], $rules['phone'], $rules['address']);

        $rules['plate_number'] = ['required', 'string', 'max:15', 'regex:/^[A-Z]{1,2} ?[0-9]{1,4} ?[A-Z]{0,3}$/', Rule::unique('users', 'plate_number')->ignore($me?->id)];
        $rules['emergency_phone'] = [
            'required', 'string', 'regex:'.config('washgo.phone_regex'),
            fn ($attribute, $value, $fail) => $value === $me?->phone ? $fail('Nomor kontak darurat harus berbeda dengan nomor HP Anda.') : null,
        ];
        // Perbarui data milik sendiri: NIK boleh sama dengan NIK profil sendiri.
        $rules['nik'] = [
            'required', 'digits:16',
            fn ($attribute, $value, $fail) => \App\Models\CourierProfile::where('nik_hash', \App\Models\CourierProfile::hashNik((string) $value))
                ->where('user_id', '!=', $me?->id)->exists() ? $fail('NIK ini sudah terdaftar sebagai kurir.') : null,
        ];

        return $rules;
    }
}
