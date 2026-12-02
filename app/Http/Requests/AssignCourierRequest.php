<?php

namespace App\Http\Requests;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** MODUL III/V — admin menugaskan kurir aktif untuk tugas jemput / antar. */
class AssignCourierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'task' => ['required', 'in:pickup,delivery'],
            'courier_id' => [
                'required', 'integer',
                Rule::exists('users', 'id')->where('role', Role::Courier->value)->where('is_active', true),
            ],
        ];
    }

    public function attributes(): array
    {
        return ['courier_id' => 'kurir', 'task' => 'jenis tugas'];
    }
}
