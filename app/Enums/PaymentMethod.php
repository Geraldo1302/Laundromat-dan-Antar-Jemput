<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cod = 'cod';
    case Transfer = 'transfer';
    case Qris = 'qris';

    public function label(): string
    {
        return match ($this) {
            self::Cod => 'COD',
            self::Transfer => 'Transfer Bank / DANA',
            self::Qris => 'QRIS',
        };
    }

    public function requiresProof(): bool
    {
        return in_array($this, [self::Cod, self::Transfer, self::Qris], true);
    }
}