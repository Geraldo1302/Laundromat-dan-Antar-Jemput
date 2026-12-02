<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Unpaid = 'unpaid';
    case PendingVerification = 'pending_verification';
    case Paid = 'paid';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Belum Lunas',
            self::PendingVerification => 'Menunggu Konfirmasi Admin',
            self::Paid => 'Lunas',
            self::Rejected => 'Bukti Ditolak',
        };
    }
}