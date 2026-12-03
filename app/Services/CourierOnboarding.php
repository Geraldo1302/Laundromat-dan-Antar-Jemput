<?php

namespace App\Services;

use App\Models\CourierProfile;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Storage;

class CourierOnboarding
{
    public const PHOTO_FIELDS = [
        'ktp_photo',
        'selfie_photo',
        'sim_photo',
        'stnk_photo',
    ];

    public function storeProfile(User $user, FormRequest $request): CourierProfile
    {
        $stored = [];

        try {
            $dir = "courier-docs/{$user->id}";

            foreach (self::PHOTO_FIELDS as $field) {
                $stored[$field] = $request->file($field)->store(
                    $dir,
                    'supabase'
                );
            }

            $data = $request->safe()->only([
                'nik',
                'birth_date',
                'sim_number',
                'sim_expires_at',
                'emergency_name',
                'emergency_phone',
                'emergency_relation',
            ]) + $stored;

            $profile = $user->courierProfile()->first() ?? new CourierProfile;

            $profile->fill($data);
            $profile->user_id = $user->id;
            $profile->nik_hash = CourierProfile::hashNik(
                (string) $request->validated('nik')
            );

            $profile->status = CourierProfile::PENDING;
            $profile->rejection_note = null;
            $profile->reviewed_by = null;
            $profile->reviewed_at = null;
            $profile->sop_agreed_at = now();

            $profile->save();

            return $profile;

        } catch (\Throwable $e) {
            foreach ($stored as $path) {
                Storage::disk('supabase')->delete($path);
            }

            throw $e;
        }
    }
}
