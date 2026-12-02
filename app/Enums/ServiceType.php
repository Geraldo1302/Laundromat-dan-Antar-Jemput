<?php

namespace App\Enums;

/** Cara pelanggan menyerahkan & menerima cucian. */
enum ServiceType: string
{
    case Delivery = 'delivery';   // antar-jemput oleh kurir
    case Dropoff = 'dropoff';     // pelanggan antar & ambil sendiri di outlet

    public function label(): string
    {
        return match ($this) {
            self::Delivery => 'Antar-Jemput (Kurir)',
            self::Dropoff => 'Antar Sendiri ke Outlet',
        };
    }

    public function short(): string
    {
        return match ($this) {
            self::Delivery => 'Antar-Jemput',
            self::Dropoff => 'Antar Sendiri',
        };
    }
}
