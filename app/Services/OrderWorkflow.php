<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Exceptions\WorkflowException;
use App\Models\Order;
use App\Models\User;
use App\Notifications\OrderAlert;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Satu-satunya pintu untuk mengubah status order. Menjamin:
 *  - hanya transisi yang sah (tidak boleh loncat status),
 *  - order Selesai/Dibatalkan terkunci,
 *  - setiap perubahan tercatat di order_status_logs (timestamp otomatis),
 *  - race condition dicegah dengan lockForUpdate().
 *
 * Pembagian tugas per role:
 *  Staff   : confirm, receiveAtOutlet, weigh, advance, markPaid/approve/rejectPayment, handover
 *  Admin   : assignCourier (+ seluruh aksi staff)
 *  Courier : confirmPickedUp, confirmDelivered
 *  Customer: cancel
 */
class OrderWorkflow
{
    /** Staff mengonfirmasi pesanan baru: Menunggu Konfirmasi -> Menunggu Penjemputan. */
    public function confirm(Order $order, User $staff): Order
    {
        return $this->locked($order, function (Order $o) use ($staff) {
            $this->assertStatus($o, OrderStatus::PendingConfirmation, 'Hanya pesanan "Menunggu Konfirmasi" yang bisa dikonfirmasi.');

            $o->handled_by = $staff->id;

            $note = $o->isDropoff()
                ? "Pesanan dikonfirmasi {$staff->name}. Silakan antar cucian ke outlet sesuai jadwal."
                : "Pesanan dikonfirmasi {$staff->name}. Menunggu kurir menjemput cucian.";

            return $this->transition($o, OrderStatus::PendingPickup, $staff, $note);
        });
    }

    /**
     * Admin menugaskan kurir.
     *  - task "pickup"  : boleh selama cucian belum dijemput,
     *  - task "delivery": boleh selama pesanan belum selesai.
     */
    public function assignCourier(Order $order, User $courier, string $task, User $admin): Order
    {
        return $this->locked($order, function (Order $o) use ($courier, $task, $admin) {
            if ($o->isLocked()) {
                throw new WorkflowException('Pesanan sudah terkunci dan tidak bisa diubah lagi.');
            }
            if (! $o->isDelivery()) {
                throw new WorkflowException('Pesanan antar sendiri tidak memerlukan kurir.');
            }
            if ($courier->role !== Role::Courier || ! $courier->is_active) {
                throw new WorkflowException('Akun yang dipilih bukan kurir aktif.');
            }

            if ($task === 'pickup') {
                if (! in_array($o->status, [OrderStatus::PendingConfirmation, OrderStatus::PendingPickup], true)) {
                    throw new WorkflowException('Kurir penjemput hanya bisa diganti sebelum cucian dijemput.');
                }
                $o->pickup_courier_id = $courier->id;
                // Penugasan baru menghapus catatan penolakan sebelumnya.
                $o->pickup_rejection_note = null;
                $o->pickup_rejected_at = null;
                $o->pickup_rejected_by = null;
                $label = 'penjemputan';
            } elseif ($task === 'delivery') {
                $o->delivery_courier_id = $courier->id;
                $label = 'pengantaran';
            } else {
                throw new WorkflowException('Jenis tugas kurir tidak dikenal.');
            }

            $o->save();
            $o->logs()->create([
                'status' => $o->status,
                'description' => "Kurir {$courier->name} ditugaskan untuk {$label}.",
                'updated_by' => $admin->id,
            ]);

            $courier->notify(new OrderAlert(
                $o,
                $task === 'pickup' ? 'Tugas penjemputan baru' : 'Tugas pengantaran baru',
                "Anda ditugaskan {$label} untuk {$o->order_code}.",
                route('courier.dashboard', ['tab' => $task]),
            ));

            return $o;
        });
    }

    /** SOP: kurir dengan SIM kedaluwarsa tidak boleh menjalankan tugas. */
    private function assertCourierEligible(User $courier): void
    {
        $profile = $courier->courierProfile()->first();

        if ($profile && $profile->sim_expires_at->isPast()) {
            throw new WorkflowException('SIM Anda sudah kedaluwarsa (SOP kurir). Perbarui data di menu Profil & SOP.');
        }
    }

    /** Kurir mengonfirmasi cucian sudah dijemput: Menunggu Penjemputan -> Sudah Dijemput. */
    public function confirmPickedUp(Order $order, User $courier): Order
    {
        return $this->locked($order, function (Order $o) use ($courier) {
            $this->assertCourierEligible($courier);
            $this->assertStatus($o, OrderStatus::PendingPickup, 'Cucian hanya bisa dikonfirmasi dijemput saat berstatus "Menunggu Penjemputan".');

            if (! $o->isDelivery() || $o->pickup_courier_id !== $courier->id) {
                throw new WorkflowException('Tugas penjemputan ini bukan milik Anda.');
            }

            $o->picked_up_at = now();

            return $this->transition($o, OrderStatus::PickingUp, $courier, "Cucian dijemput kurir {$courier->name} dan dibawa ke outlet.");
        });
    }

    /**
     * Kurir menolak tugas penjemputan (alasan wajib). Tugas dilepas dari kurir tersebut,
     * lalu semua admin aktif diberi notifikasi untuk menugaskan kurir lain.
     */
    public function rejectPickup(Order $order, User $courier, string $reason): Order
    {
        return $this->locked($order, function (Order $o) use ($courier, $reason) {
            $this->assertStatus($o, OrderStatus::PendingPickup, 'Penjemputan hanya bisa ditolak saat berstatus \"Menunggu Penjemputan\".');

            if (! $o->isDelivery() || $o->pickup_courier_id !== $courier->id) {
                throw new WorkflowException('Tugas penjemputan ini bukan milik Anda.');
            }

            $reason = trim($reason);
            if ($reason === '') {
                throw new WorkflowException('Alasan penolakan wajib diisi.');
            }

            $o->pickup_courier_id = null;
            $o->pickup_rejection_note = $reason;
            $o->pickup_rejected_at = now();
            $o->pickup_rejected_by = $courier->id;
            $o->save();

            $o->logs()->create([
                'status' => $o->status,
                'description' => "Kurir {$courier->name} menolak penjemputan. Alasan: {$reason}",
                'updated_by' => $courier->id,
            ]);

            User::query()->where('role', Role::Admin->value)->where('is_active', true)->get()->each(
                fn (User $admin) => $admin->notify(new OrderAlert(
                    $o,
                    'Penjemputan ditolak kurir',
                    "{$courier->name} menolak menjemput {$o->order_code}. Alasan: {$reason}. Mohon tugaskan kurir lain.",
                    route('admin.assignments.index', ['tab' => 'pickup']),
                ))
            );

            return $o;
        });
    }

    /** Antar sendiri: staff menerima cucian yang dibawa pelanggan -> Cucian Diterima di Outlet. */
    public function receiveAtOutlet(Order $order, User $staff): Order
    {
        return $this->locked($order, function (Order $o) use ($staff) {
            $this->assertStatus($o, OrderStatus::PendingPickup, 'Cucian hanya bisa diterima saat berstatus "Menunggu Cucian Diantar".');

            if (! $o->isDropoff()) {
                throw new WorkflowException('Pesanan antar-jemput dijemput oleh kurir, bukan diterima langsung di outlet.');
            }

            $o->handled_by ??= $staff->id;
            $o->picked_up_at = now();

            return $this->transition($o, OrderStatus::PickingUp, $staff, "Cucian diterima {$staff->name} di outlet.");
        });
    }

    /**
     * Input berat aktual -> hitung tagihan:
     * Total = Σ(berat × harga layanan) + ongkos kirim  -> status "Ditimbang & Menunggu Pembayaran".
     *
     * @param  array<int|string, float|int|string>  $weights  [order_item_id => berat kg]
     */
    public function weigh(Order $order, array $weights, User $staff): Order
    {
        return $this->locked($order, function (Order $o) use ($weights, $staff) {
            $this->assertStatus($o, OrderStatus::PickingUp, 'Pesanan hanya bisa ditimbang setelah cucian dijemput kurir / diterima di outlet.');

            $o->load('items.service');
            $perKg = $o->items->filter(fn ($item) => $item->service->isPerKg());

            foreach ($perKg as $item) {
                $weight = $weights[$item->id] ?? null;
                if (! is_numeric($weight) || (float) $weight <= 0) {
                    throw new WorkflowException("Berat untuk \"{$item->service->name}\" wajib diisi dan harus lebih dari 0.");
                }
                $item->quantity_or_weight = round((float) $weight, 2);
                $item->subtotal = (int) round($item->quantity_or_weight * $item->price_per_unit);
                $item->save();
            }

            $o->total_price = (int) $o->items->sum('subtotal') + $o->delivery_fee;
            $o->handled_by ??= $staff->id;

            $weightText = $perKg->map(fn ($i) => rtrim(rtrim(number_format((float) $i->quantity_or_weight, 2, ',', '.'), '0'), ',').' kg')->implode(', ');
            $total = 'Rp '.number_format($o->total_price, 0, ',', '.');
            $weightText = $weightText !== '' ? "({$weightText}). " : '(layanan per pcs). ';

            return $this->transition($o, OrderStatus::Weighed, $staff, "Cucian ditimbang {$weightText}Total tagihan {$total}.");
        });
    }

    /** Konfirmasi pembayaran lunas manual (staff saja; hanya setelah cucian ditimbang). */
    public function markPaid(Order $order, User $actor): Order
    {
        $this->assertStaff($actor);

        return $this->locked($order, function (Order $o) use ($actor) {
            $this->assertCanSettle($o);

            $this->notifyCustomer($o, 'Pembayaran berhasil', "Pembayaran {$o->order_code} telah dikonfirmasi LUNAS. Terima kasih!");

            return $this->settle($o, $actor, 'Pembayaran dikonfirmasi lunas ('.$o->payment_method->label().').');
        });
    }

    /** Pelanggan mengunggah bukti pembayaran -> menunggu verifikasi staff. */
    public function submitPaymentProof(Order $order, PaymentMethod $method, ?string $bank, UploadedFile $file, User $customer): Order
    {
        return $this->locked($order, function (Order $o) use ($method, $bank, $file, $customer) {
            $this->assertCanSettle($o);

            if ($o->payment_proof && Storage::disk('public')->exists($o->payment_proof)) {
                Storage::disk('public')->delete($o->payment_proof);
            }

            $o->payment_method = $method;
            $o->payment_bank = $method === PaymentMethod::Transfer ? $bank : null;
            $o->payment_proof = $file->store('payment-proofs', 'public');
            $o->payment_status = PaymentStatus::PendingVerification;
            $o->payment_rejection_note = null;
            $o->save();

            $o->logs()->create([
                'status' => $o->status,
                'description' => 'Pelanggan mengunggah bukti pembayaran ('.$method->label().'). Menunggu verifikasi.',
                'updated_by' => $customer->id,
            ]);

            // Sistem otomatis memberi tahu semua staff aktif (hanya staff yang memverifikasi pembayaran).
            $total = 'Rp '.number_format($o->total_price, 0, ',', '.');
            $recipients = User::query()->where('role', Role::Staff->value)->where('is_active', true)->get();
            foreach ($recipients as $recipient) {
                $recipient->notify(new OrderAlert(
                    $o,
                    'Bukti pembayaran baru',
                    "{$customer->name} mengunggah bukti {$method->label()} untuk {$o->order_code} ({$total}). Mohon diverifikasi.",
                    route('staff.queue', ['tab' => $o->status->queueTab() ?? 'outlet']),
                ));
            }

            return $o;
        });
    }

    /** Staff menyetujui bukti pembayaran yang diunggah pelanggan. */
    public function approvePayment(Order $order, User $actor): Order
    {
        $this->assertStaff($actor);

        return $this->locked($order, function (Order $o) use ($actor) {
            $this->assertCanSettle($o);

            if (! $o->payment_proof) {
                throw new WorkflowException('Pesanan ini belum memiliki bukti pembayaran.');
            }

            $o->payment_rejection_note = null;
            $o->payment_verified_at = now();
            $o->payment_verified_by = $actor->id;

            $this->notifyCustomer($o, 'Pembayaran berhasil', "Pembayaran {$o->order_code} telah diverifikasi LUNAS. Terima kasih!");

            return $this->settle($o, $actor, 'Bukti pembayaran diverifikasi: LUNAS ('.$o->payment_method->label().').');
        });
    }

    /** Staff menolak bukti pembayaran; pelanggan diminta mengunggah ulang. */
    public function rejectPayment(Order $order, string $reason, User $actor): Order
    {
        $this->assertStaff($actor);

        return $this->locked($order, function (Order $o) use ($reason, $actor) {
            $this->assertCanSettle($o);

            if (! $o->payment_proof) {
                throw new WorkflowException('Pesanan ini belum memiliki bukti pembayaran.');
            }

            if (Storage::disk('public')->exists($o->payment_proof)) {
                Storage::disk('public')->delete($o->payment_proof);
            }

            $o->payment_proof = null;
            $o->payment_status = PaymentStatus::Rejected;
            $o->payment_rejection_note = $reason;
            $o->payment_verified_at = null;
            $o->payment_verified_by = null;
            $o->save();

            $o->logs()->create([
                'status' => $o->status,
                'description' => 'Bukti pembayaran ditolak: '.$reason,
                'updated_by' => $actor->id,
            ]);

            $this->notifyCustomer($o, 'Bukti pembayaran ditolak', "Bukti {$o->order_code} ditolak: {$reason}. Silakan unggah ulang.");

            return $o;
        });
    }

    /**
     * Majukan tahap proses outlet: Ditimbang -> Dicuci -> Disetrika -> Siap Diantar/Diambil.
     * Tahap serah terima ditangani handover() / kurir.
     */
    public function advance(Order $order, User $staff): Order
    {
        return $this->locked($order, function (Order $o) use ($staff) {
            if ($o->isLocked()) {
                throw new WorkflowException('Pesanan sudah terkunci dan tidak bisa diubah lagi.');
            }

            $next = match ($o->status) {
                OrderStatus::Weighed => OrderStatus::Washing,
                OrderStatus::Washing => OrderStatus::Ironing,
                OrderStatus::Ironing => OrderStatus::ReadyForDelivery,
                default => throw new WorkflowException('Gunakan aksi yang sesuai untuk tahap ini (konfirmasi, terima, timbang, atau serah terima).'),
            };

            // Transfer/QRIS wajib lunas sebelum produksi; COD boleh langsung jalan.
            if ($next === OrderStatus::Washing && $o->payment_method !== PaymentMethod::Cod && ! $o->isPaid()) {
                throw new WorkflowException('Pembayaran transfer/QRIS harus dikonfirmasi lunas sebelum dicuci.');
            }

            return $this->transition($o, $next, $staff, match ($next) {
                OrderStatus::Washing => 'Cucian mulai dicuci.',
                OrderStatus::Ironing => 'Cucian selesai dicuci dan mulai disetrika.',
                default => $o->isDropoff()
                    ? 'Cucian bersih dan rapi, siap diambil di outlet.'
                    : 'Cucian bersih dan rapi, siap diantar.',
            });
        });
    }

    /**
     * Serah terima cucian bersih oleh staff:
     *  - antar-jemput : diserahkan ke kurir pengantar -> Sedang Diantar (kurir wajib sudah ditugaskan),
     *  - antar sendiri: diserahkan ke pelanggan di outlet -> Selesai (wajib sudah lunas).
     */
    public function handover(Order $order, User $staff): Order
    {
        return $this->locked($order, function (Order $o) use ($staff) {
            $this->assertStatus($o, OrderStatus::ReadyForDelivery, 'Serah terima hanya bisa dilakukan saat cucian berstatus "Siap Diantar/Diambil".');

            // Cucian baru boleh diserahkan (ke kurir / pelanggan) setelah lunas.
            // Pengecualian: COD antar-jemput, dibayar tunai ke kurir saat cucian tiba.
            $codViaCourier = $o->payment_method === PaymentMethod::Cod && $o->isDelivery();
            if (! $o->isPaid() && ! $codViaCourier) {
                throw new WorkflowException($o->isDropoff()
                    ? 'Pelanggan harus melunasi pembayaran sebelum mengambil cucian.'
                    : 'Pelanggan belum membayar. Cucian baru bisa diserahkan ke kurir setelah pembayaran lunas.');
            }

            if ($o->isDropoff()) {

                $o->delivered_at = now();

                return $this->transition($o, OrderStatus::Completed, $staff, 'Cucian diserahkan kepada pelanggan di outlet. Pesanan selesai.');
            }

            $courier = $o->delivery_courier_id ? User::find($o->delivery_courier_id) : null;
            if (! $courier) {
                throw new WorkflowException('Belum ada kurir pengantar yang ditugaskan admin untuk pesanan ini.');
            }

            return $this->transition($o, OrderStatus::Delivering, $staff, "Cucian diserahkan kepada kurir {$courier->name} untuk diantar.");
        });
    }

    /**
     * Kurir mengonfirmasi cucian sudah diterima pelanggan -> Selesai.
     * COD yang belum lunas dianggap dibayar tunai kepada kurir saat serah terima.
     */
    public function confirmDelivered(Order $order, User $courier, UploadedFile $proofPhoto): Order
    {
        return $this->locked($order, function (Order $o) use ($courier, $proofPhoto) {
            $this->assertCourierEligible($courier);
            $this->assertStatus($o, OrderStatus::Delivering, 'Pengantaran hanya bisa dikonfirmasi saat cucian berstatus "Sedang Diantar".');

            if ($o->delivery_courier_id !== $courier->id) {
                throw new WorkflowException('Tugas pengantaran ini bukan milik Anda.');
            }

            if (! $o->isPaid()) {
                if ($o->payment_method !== PaymentMethod::Cod) {
                    throw new WorkflowException('Pembayaran belum lunas. Hubungi staff outlet sebelum menyerahkan cucian.');
                }

                $o->payment_status = PaymentStatus::Paid;
                $o->paid_at = now();
                $o->save();
                $o->logs()->create([
                    'status' => $o->status,
                    'description' => "Pembayaran COD diterima tunai oleh kurir {$courier->name}.",
                    'updated_by' => $courier->id,
                ]);
                $this->notifyCustomer($o, 'Pembayaran berhasil', "Pembayaran tunai (COD) {$o->order_code} telah diterima kurir {$courier->name}. Terima kasih!");
            }

            // Foto bukti penerimaan disimpan di disk privat; hanya pihak berwenang yang bisa melihatnya.
            $o->delivery_proof = $proofPhoto->store('delivery-proofs', 'local');
            $o->delivered_at = now();

            return $this->transition($o, OrderStatus::Completed, $courier, "Cucian diterima pelanggan (kurir {$courier->name}) dengan foto bukti penerimaan. Pesanan selesai.");
        });
    }

    /** Pelanggan/admin membatalkan — hanya selama cucian belum dijemput/diterima. */
    public function cancel(Order $order, User $actor): Order
    {
        return $this->locked($order, function (Order $o) use ($actor) {
            if ($o->isLocked()) {
                throw new WorkflowException('Pesanan sudah terkunci dan tidak bisa diubah lagi.');
            }
            if (! in_array($o->status, [OrderStatus::PendingConfirmation, OrderStatus::PendingPickup], true)) {
                throw new WorkflowException('Pesanan hanya bisa dibatalkan sebelum cucian dijemput.');
            }

            return $this->transition($o, OrderStatus::Cancelled, $actor, 'Pesanan dibatalkan.');
        });
    }

    // ------------------------------------------------------------------

    private function notifyCustomer(Order $o, string $title, string $message): void
    {
        $customer = User::find($o->user_id);
        $customer?->notify(new OrderAlert($o, $title, $message, route('customer.orders.show', $o)));
    }

    /** Konfirmasi/penolakan pembayaran hanya boleh dilakukan staff (bukan admin). */
    private function assertStaff(User $actor): void
    {
        if (! $actor->isStaff()) {
            throw new WorkflowException('Konfirmasi pembayaran hanya dapat dilakukan oleh staff.');
        }
    }

    private function assertCanSettle(Order $o): void
    {
        if ($o->isLocked()) {
            throw new WorkflowException('Pesanan sudah terkunci.');
        }
        if (! $o->status->isWeighed()) {
            throw new WorkflowException('Pembayaran baru bisa dikonfirmasi setelah cucian ditimbang.');
        }
        if ($o->isPaid()) {
            throw new WorkflowException('Pesanan ini sudah lunas.');
        }
    }

    private function settle(Order $o, User $actor, string $description): Order
    {
        $o->payment_status = PaymentStatus::Paid;
        $o->paid_at = now();
        $o->save();

        $o->logs()->create([
            'status' => $o->status,
            'description' => $description,
            'updated_by' => $actor->id,
        ]);

        return $o;
    }

    private function assertStatus(Order $order, OrderStatus $expected, string $message): void
    {
        if ($order->isLocked()) {
            throw new WorkflowException('Pesanan sudah terkunci dan tidak bisa diubah lagi.');
        }
        if ($order->status !== $expected) {
            throw new WorkflowException($message);
        }
    }

    private function transition(Order $order, OrderStatus $to, User $by, string $description): Order
    {
        $order->status = $to;
        $order->save();

        $order->logs()->create([
            'status' => $to,
            'description' => $description,
            'updated_by' => $by->id,
        ]);

        return $order;
    }

    /** Jalankan dalam transaksi dengan row lock agar dua petugas tidak saling menimpa. */
    private function locked(Order $order, \Closure $callback): Order
    {
        return DB::transaction(function () use ($order, $callback) {
            $fresh = Order::query()->lockForUpdate()->findOrFail($order->getKey());

            return $callback($fresh)->load(['items.service', 'logs', 'zone', 'customer', 'handler', 'pickupCourier', 'deliveryCourier']);
        });
    }
}
