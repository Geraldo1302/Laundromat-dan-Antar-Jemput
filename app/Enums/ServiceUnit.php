<?php

namespace App\Enums;

enum ServiceUnit: string
{
    case Kg = 'kg';
    case Pcs = 'pcs';

    public function label(): string
    {
        return match ($this) {
            self::Kg => 'per Kg',
            self::Pcs => 'per Pcs',
        };
    }
}
