<?php

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;

/**
 * MODUL VI — Otorisasi level objek. Mencegah IDOR:
 * pelanggan hanya boleh menyentuh pesanannya sendiri, kurir hanya tugas miliknya,
 * walau URL/ID ditebak.
 */
class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return $user->isAdmin()
            || $user->isStaff()
            || $order->user_id === $user->id
            || $this->isAssignedCourier($user, $order);
    }

    /** Hanya pemilik pesanan yang boleh membayar / mengunggah bukti pembayaran. */
    public function pay(User $user, Order $order): bool
    {
        return $order->user_id === $user->id;
    }

    /**
     * Nota digital: pemilik atau staff/admin, hanya setelah ditimbang (tagihan final)
     * DAN pembayaran sudah dikonfirmasi lunas. Pesanan belum lunas tidak mendapat nota.
     */
    public function viewNota(User $user, Order $order): bool
    {
        return ($user->isAdmin() || $user->isStaff() || $order->user_id === $user->id)
            && $order->isWeighed()
            && $order->isPaid();
    }

    /** Bukti pembayaran hanya untuk pemilik pesanan, staff, dan admin (kurir tidak). */
    public function viewProof(User $user, Order $order): bool
    {
        return $user->isAdmin() || $user->isStaff() || $order->user_id === $user->id;
    }

    /** Foto bukti penerimaan: pemilik, staff, admin, dan kurir yang ditugaskan. */
    public function viewDeliveryProof(User $user, Order $order): bool
    {
        return $user->isAdmin() || $user->isStaff() || $order->user_id === $user->id || $this->isAssignedCourier($user, $order);
    }

    /** Pelanggan (pemilik) atau admin boleh membatalkan, hanya sebelum cucian dijemput/diterima. */
    public function cancel(User $user, Order $order): bool
    {
        return ($order->user_id === $user->id || $user->isAdmin())
            && in_array($order->status, [OrderStatus::PendingConfirmation, OrderStatus::PendingPickup], true);
    }

    /** Operasional outlet (konfirmasi, timbang, ubah status, serah terima) — staff/admin. Konfirmasi bayar: lihat verifyPayment (staff saja). */
    public function operate(User $user, Order $order): bool
    {
        return $user->isStaff() || $user->isAdmin();
    }

    /** Konfirmasi pesanan baru — hanya staff. Admin tidak boleh. */
    public function confirm(User $user, Order $order): bool
    {
        return $user->isStaff();
    }

    /** Konfirmasi pembayaran (lunas / tolak bukti) — hanya staff. Admin tidak boleh. */
    public function verifyPayment(User $user, Order $order): bool
    {
        return $user->isStaff();
    }

    /** Penugasan kurir — hanya admin. */
    public function assign(User $user, Order $order): bool
    {
        return $user->isAdmin();
    }

    /** Tugas penjemputan / pengantaran: hanya kurir yang ditugaskan pada pesanan tersebut. */
    public function courierTask(User $user, Order $order): bool
    {
        return $this->isAssignedCourier($user, $order);
    }

    /** Rating & ulasan: pemilik, pesanan selesai, dan belum pernah diulas. */
    public function review(User $user, Order $order): bool
    {
        return $order->user_id === $user->id
            && $order->status === OrderStatus::Completed
            && ! $order->review()->exists();
    }

    private function isAssignedCourier(User $user, Order $order): bool
    {
        return $user->isCourier()
            && ($order->pickup_courier_id === $user->id || $order->delivery_courier_id === $user->id);
    }
}