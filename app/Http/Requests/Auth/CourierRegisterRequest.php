<?php

namespace App\Http\Requests\Auth;

use App\Models\CourierProfile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
- MODUL III — Validasi pendaftaran kurir sesuai SOP (identitas, SIM, kendaraan, kontak darurat, dokumen).
 */
class CourierRegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nik' => preg_replace('/\D+/', '', (string) $this->input('nik')),
            'sim_number' => preg_replace('/\D+/', '', (string) $this->input('sim_number')),
            'plate_number' => strtoupper(trim(preg_replace('/\s+/', ' ', (string) $this->input('plate_number')))),
        ]);
    }

    public function rules(): array
    {
        $image = ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'];

        return [
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'regex:'.config('washgo.phone_regex')],
            'birth_date' => ['required', 'date', 'after:1950-01-01', 'before_or_equal:'.now()->subYears(18)->toDateString()],
            'address' => ['required', 'string', 'min:10', 'max:500'],
            'password' => ['required', 'confirmed', Password::defaults()],

            'nik' => [
                'required', 'digits:16',
                function ($attribute, $value, $fail) {
                    if (CourierProfile::where('nik_hash', CourierProfile::hashNik((string) $value))->exists()) {
                        $fail('NIK ini sudah terdaftar sebagai kurir.');
                    }
                },
            ],
            'vehicle_type' => ['required', Rule::in(['Motor', 'Mobil'])],
            'plate_number' => ['required', 'string', 'max:15', 'regex:/^[A-Z]{1,2} ?[0-9]{1,4} ?[A-Z]{0,3}$/', Rule::unique('users', 'plate_number')],
            'sim_number' => ['required', 'digits_between:12,14'],
            'sim_expires_at' => ['required', 'date', 'after:'.now()->addDays(30)->toDateString()],

            'emergency_name' => ['required', 'string', 'min:3', 'max:100'],
            'emergency_phone' => ['required', 'string', 'regex:'.config('washgo.phone_regex'), 'different:phone'],
            'emergency_relation' => ['required', 'string', 'max:30'],

            'ktp_photo' => $image,
            'selfie_photo' => $image,
            'sim_photo' => $image,
            'stnk_photo' => $image,

            'agree_sop' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'birth_date.before_or_equal' => 'Usia kurir minimal 18 tahun.',
            'nik.digits' => 'NIK harus 16 digit angka.',
            'sim_number.digits_between' => 'Nomor SIM harus 12–14 digit angka.',
            'sim_expires_at.after' => 'Masa berlaku SIM minimal 30 hari ke depan.',
            'plate_number.regex' => 'Format plat nomor tidak valid. Contoh: M 3895 BD',
            'plate_number.unique' => 'Plat nomor ini sudah terdaftar.',
            'emergency_phone.different' => 'Nomor kontak darurat harus berbeda dengan nomor HP Anda.',
            'agree_sop.accepted' => 'Anda harus menyetujui SOP kurir WashGo.',
            '*.image' => 'File harus berupa gambar JPG, PNG, atau WEBP.',
            '*.mimes' => 'Format file harus JPG, JPEG, PNG, atau WEBP.',
            '*.max' => 'Ukuran setiap foto maksimal 1 MB agar total unggahan tidak melebihi batas server.',
            '*.uploaded' => 'File gagal diunggah. Pastikan ukuran tiap foto maksimal 1 MB.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama lengkap', 'birth_date' => 'tanggal lahir', 'address' => 'alamat domisili',
            'nik' => 'NIK', 'vehicle_type' => 'jenis kendaraan', 'plate_number' => 'plat nomor',
            'sim_number' => 'nomor SIM', 'sim_expires_at' => 'masa berlaku SIM',
            'emergency_name' => 'nama kontak darurat', 'emergency_phone' => 'nomor kontak darurat',
            'emergency_relation' => 'hubungan kontak darurat',
            'ktp_photo' => 'foto KTP', 'selfie_photo' => 'selfie dengan KTP', 'sim_photo' => 'foto SIM', 'stnk_photo' => 'foto STNK',
            'agree_sop' => 'persetujuan SOP',
        ];
    }
}