<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** MODUL II/VI — profil & dokumen verifikasi kurir (NIK dan nomor SIM terenkripsi di database). */
#[Fillable([
    'nik', 'birth_date', 'sim_number', 'sim_expires_at',
    'emergency_name', 'emergency_phone', 'emergency_relation',
    'ktp_photo', 'selfie_photo', 'sim_photo', 'stnk_photo',
])]
class CourierProfile extends Model
{
    public const PENDING = 'pending';

    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    /** Jenis dokumen yang boleh diunduh admin -> kolom. */
    public const DOCUMENTS = [
        'ktp' => ['ktp_photo', 'Foto KTP'],
        'selfie' => ['selfie_photo', 'Selfie memegang KTP'],
        'sim' => ['sim_photo', 'Foto SIM C'],
        'stnk' => ['stnk_photo', 'Foto STNK'],
    ];

    protected function casts(): array
    {
        return [
            'nik' => 'encrypted',
            'sim_number' => 'encrypted',
            'birth_date' => 'date',
            'sim_expires_at' => 'date',
            'reviewed_at' => 'datetime',
            'sop_agreed_at' => 'datetime',
        ];
    }

    public static function hashNik(string $nik): string
    {
        return hash_hmac('sha256', $nik, (string) config('app.key'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::APPROVED => 'Disetujui',
            self::REJECTED => 'Ditolak',
            default => 'Menunggu Verifikasi',
        };
    }

    /** NIK disamarkan untuk tampilan daftar: 3510••••••••0001 */
    public function maskedNik(): string
    {
        $nik = (string) $this->nik;

        return substr($nik, 0, 4).str_repeat('•', max(0, strlen($nik) - 8)).substr($nik, -4);
    }
}
