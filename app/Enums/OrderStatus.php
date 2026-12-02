<?php

namespace App\Enums;

/**
 * State machine status cucian WashGo.
 * Urutan case = urutan alur bisnis (kecuali Cancelled yang di luar alur).
 *
 * Antar-jemput : Menunggu Konfirmasi -> Menunggu Penjemputan -> Sudah Dijemput -> Ditimbang -> Dicuci
 *                -> Disetrika -> Siap Diantar -> Sedang Diantar -> Selesai
 * Antar sendiri: Menunggu Konfirmasi -> Menunggu Cucian Diantar -> Cucian Diterima -> Ditimbang -> Dicuci
 *                -> Disetrika -> Siap Diambil -> Selesai   (tanpa tahap "Sedang Diantar")
 */
enum OrderStatus: string
{
    case PendingConfirmation = 'pending_confirmation';
    case PendingPickup = 'pending_pickup';
    case PickingUp = 'picking_up';
    case Weighed = 'weighed';
    case Washing = 'washing';
    case Ironing = 'ironing';
    case ReadyForDelivery = 'ready_for_delivery';
    case Delivering = 'delivering';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PendingConfirmation => 'Menunggu Konfirmasi',
            self::PendingPickup => 'Menunggu Penjemputan',
            self::PickingUp => 'Sudah Dijemput',
            self::Weighed => 'Ditimbang & Menunggu Pembayaran',
            self::Washing => 'Sedang Dicuci',
            self::Ironing => 'Sedang Disetrika',
            self::ReadyForDelivery => 'Siap Diantar',
            self::Delivering => 'Sedang Diantar',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /** Label sesuai jenis layanan (antar sendiri memakai istilah outlet). */
    public function labelFor(?ServiceType $type): string
    {
        if ($type === ServiceType::Dropoff) {
            return match ($this) {
                self::PendingPickup => 'Menunggu Cucian Diantar',
                self::PickingUp => 'Cucian Diterima di Outlet',
                self::ReadyForDelivery => 'Siap Diambil',
                default => $this->label(),
            };
        }

        return $this->label();
    }

    /** Label singkat untuk stepper. */
    public function shortLabelFor(?ServiceType $type = null): string
    {
        return match ($this) {
            self::Weighed => 'Ditimbang',
            default => $this->labelFor($type),
        };
    }

    public function shortLabel(): string
    {
        return $this->shortLabelFor(null);
    }

    /** Nama warna badge (dipetakan di komponen status-badge). */
    public function tone(): string
    {
        return match ($this) {
            self::PendingConfirmation, self::PendingPickup => 'amber',
            self::PickingUp => 'sky',
            self::Weighed => 'violet',
            self::Washing, self::Ironing => 'cyan',
            self::ReadyForDelivery, self::Delivering => 'indigo',
            self::Completed => 'emerald',
            self::Cancelled => 'rose',
        };
    }

    /** Langkah alur normal (tanpa Cancelled). @return list<self> */
    public static function flow(): array
    {
        return array_values(array_filter(self::cases(), fn (self $s) => $s !== self::Cancelled));
    }

    /** Alur menurut jenis layanan: antar sendiri melewati tahap "Sedang Diantar". @return list<self> */
    public static function flowFor(?ServiceType $type): array
    {
        return array_values(array_filter(
            self::flow(),
            fn (self $s) => ! ($type === ServiceType::Dropoff && $s === self::Delivering),
        ));
    }

    public function position(): int
    {
        $index = array_search($this, self::flow(), true);

        return $index === false ? -1 : $index;
    }

    /** Status final = terkunci, tidak boleh diubah lagi. */
    public function isFinal(): bool
    {
        return $this === self::Completed || $this === self::Cancelled;
    }

    /** Apakah berat aktual sudah ditimbang (tagihan sudah final)? */
    public function isWeighed(): bool
    {
        return $this !== self::Cancelled && $this->position() >= self::Weighed->position();
    }

    /** Tab antrean staff: new | pickup | outlet | delivery | null. */
    public function queueTab(): ?string
    {
        return match ($this) {
            self::PendingConfirmation => 'new',
            self::PendingPickup, self::PickingUp => 'pickup',
            self::Weighed, self::Washing, self::Ironing => 'outlet',
            self::ReadyForDelivery, self::Delivering => 'delivery',
            default => null,
        };
    }

    /** @return list<self> */
    public static function forTab(string $tab): array
    {
        return array_values(array_filter(self::cases(), fn (self $s) => $s->queueTab() === $tab));
    }
}
