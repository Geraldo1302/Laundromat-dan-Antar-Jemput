<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\CourierProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Melengkapi data kurir demo seperti saat mendaftar lewat /register/kurir:
 * identitas (NIK, tanggal lahir), SIM, kendaraan, kontak darurat, 4 dokumen verifikasi,
 * persetujuan SOP, dan status verifikasi "Disetujui" oleh admin. Aman dijalankan berulang.
 */
class CourierProfileSeeder extends Seeder
{
    /** email => data pendaftaran kurir */
    private const DATA = [
        'ilham@washgo.test' => [
            'nik' => '3526011503980001',
            'birth_date' => '1998-03-15',
            'sim_number' => '980312345678',
            'sim_expires_at' => '+3 years',
            'emergency_name' => 'Siti Aminah',
            'emergency_phone' => '085607631850',
            'emergency_relation' => 'Ibu',
            'vehicle_type' => 'Motor',
            'plate_number' => 'M 3895 BD',
        ],
        'cici@washgo.test' => [
            'nik' => '3526014407000002',
            'birth_date' => '2000-07-04',
            'sim_number' => '000745678901',
            'sim_expires_at' => '+2 years',
            'emergency_name' => 'Andi Pratama',
            'emergency_phone' => '081200000099',
            'emergency_relation' => 'Kakak',
            'vehicle_type' => 'Motor',
            'plate_number' => 'M 4521 CD',
        ],
    ];

    public function run(): void
    {
        $admin = User::where('role', Role::Admin->value)->first();

        foreach (self::DATA as $email => $d) {
            $user = User::where('email', $email)->where('role', Role::Courier->value)->first();
            if (! $user) {
                continue;
            }

            // Data kendaraan pada akun (sama seperti isian pendaftaran).
            $user->forceFill(['vehicle_type' => $d['vehicle_type'], 'plate_number' => $d['plate_number']])->save();

            $profile = $user->courierProfile()->first() ?? new CourierProfile;
            $profile->fill([
                'nik' => $d['nik'],
                'birth_date' => $d['birth_date'],
                'sim_number' => $d['sim_number'],
                'sim_expires_at' => now()->modify($d['sim_expires_at'])->toDateString(),
                'emergency_name' => $d['emergency_name'],
                'emergency_phone' => $d['emergency_phone'],
                'emergency_relation' => $d['emergency_relation'],
                'ktp_photo' => $this->document($user, 'ktp', 'Foto KTP'),
                'selfie_photo' => $this->document($user, 'selfie', 'Selfie memegang KTP'),
                'sim_photo' => $this->document($user, 'sim', 'Foto SIM C'),
                'stnk_photo' => $this->document($user, 'stnk', 'Foto STNK'),
            ]);
            $profile->user_id = $user->id;
            $profile->nik_hash = CourierProfile::hashNik($d['nik']);
            $profile->status = CourierProfile::APPROVED;
            $profile->rejection_note = null;
            $profile->reviewed_by = $admin?->id;
            $profile->reviewed_at = now();
            $profile->sop_agreed_at = $profile->sop_agreed_at ?? now();
            $profile->save();
        }
    }

    /** Simpan gambar placeholder dokumen ke disk privat (file asli diunggah kurir saat mendaftar). */
    private function document(User $user, string $type, string $label): string
    {
        $path = "courier-docs/{$user->id}/demo-{$type}.png";

        if (! Storage::disk('local')->exists($path)) {
            Storage::disk('local')->put($path, $this->placeholderPng("{$label} — {$user->name} (DEMO)"));
        }

        return $path;
    }

    private function placeholderPng(string $text): string
    {
        if (function_exists('imagecreatetruecolor')) {
            $img = imagecreatetruecolor(640, 400);
            imagefill($img, 0, 0, imagecolorallocate($img, 240, 249, 255));
            imagerectangle($img, 8, 8, 631, 391, imagecolorallocate($img, 125, 211, 252));
            imagestring($img, 5, 24, 180, $text, imagecolorallocate($img, 3, 105, 161));
            ob_start();
            imagepng($img);

            return (string) ob_get_clean();
        }

        // Cadangan bila ekstensi GD tidak aktif: PNG 1x1.
        return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');
    }
}
