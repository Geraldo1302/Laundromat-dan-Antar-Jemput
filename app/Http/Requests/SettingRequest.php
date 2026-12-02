<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** MODUL III — validasi Pengaturan Sistem berdasarkan definisi di config/washgo.php. */
class SettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return collect(config('washgo.settings'))
            ->map(fn (array $def) => $def[4])
            ->all();
    }

    public function attributes(): array
    {
        return collect(config('washgo.settings'))->map(fn (array $def) => strtolower($def[0]))->all();
    }
}
