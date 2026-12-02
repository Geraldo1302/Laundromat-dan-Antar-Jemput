<?php

namespace App\Enums;

/**
 * MODUL V — empat role WashGo: admin, staff (petugas outlet), courier (petugas kurir), customer.
 */
enum Role: string
{
    case Admin = 'admin';
    case Staff = 'staff';
    case Courier = 'courier';
    case Customer = 'customer';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Staff => 'Staff',
            self::Courier => 'Kurir',
            self::Customer => 'Pelanggan',
        };
    }

    /** Nama route halaman utama setiap role setelah login. */
    public function homeRoute(): string
    {
        return match ($this) {
            self::Admin => 'admin.dashboard',
            self::Staff => 'staff.queue',
            self::Courier => 'courier.dashboard',
            self::Customer => 'customer.dashboard',
        };
    }
}
