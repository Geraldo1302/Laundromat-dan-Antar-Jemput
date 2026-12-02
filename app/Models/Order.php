<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ServiceType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'order_code',
    'user_id',
    'service_type',
    'shipping_zone_id',
    'pickup_address',
    'pickup_lat',
    'pickup_lng',
    'distance_km',
    'shipping_zone_label',
    'pickup_schedule',
    'notes',
    'delivery_fee',
    'total_price',
    'payment_method',
    'payment_bank',
    'payment_status',
    'payment_proof',
    'payment_rejection_note',
    'payment_verified_at',
    'payment_verified_by',
])]
class Order extends Model
{
    protected function casts(): array
    {
        return [
            'pickup_schedule' => 'datetime',
            'paid_at' => 'datetime',
            'picked_up_at' => 'datetime',
            'delivered_at' => 'datetime',
            'pickup_lat' => 'float',
            'pickup_lng' => 'float',
            'distance_km' => 'float',
            'service_type' => ServiceType::class,
            'payment_verified_at' => 'datetime',
            'pickup_rejected_at' => 'datetime',
            'delivery_fee' => 'integer',
            'total_price' => 'integer',
            'status' => OrderStatus::class,
            'payment_method' => PaymentMethod::class,
            'payment_status' => PaymentStatus::class,
        ];
    }

    /** URL memakai kode order (WSH-...), bukan ID berurutan. */
    public function getRouteKeyName(): string
    {
        return 'order_code';
    }

    // ---- Relasi ----
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payment_verified_by');
    }

    /** Kurir yang ditugaskan menjemput cucian (hanya antar-jemput). */
    /** Kurir yang terakhir menolak tugas penjemputan (alasan di pickup_rejection_note). */
    public function pickupRejectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pickup_rejected_by');
    }

    public function pickupCourier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pickup_courier_id');
    }

    /** Kurir yang ditugaskan mengantar cucian bersih (hanya antar-jemput). */
    public function deliveryCourier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivery_courier_id');
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(ShippingZone::class, 'shipping_zone_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class)->orderBy('created_at')->orderBy('id');
    }

    // ---- Scope ----
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNotIn('status', [OrderStatus::Completed->value, OrderStatus::Cancelled->value]);
    }

    public function scopeInTab(Builder $query, string $tab): Builder
    {
        return $query->whereIn('status', array_map(fn (OrderStatus $s) => $s->value, OrderStatus::forTab($tab)));
    }

    public function scopeBetween(Builder $query, ?string $from, ?string $to): Builder
    {
        return $query
            ->when($from, fn (Builder $q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn (Builder $q) => $q->whereDate('created_at', '<=', $to));
    }

    /** Tugas penjemputan / pengantaran milik seorang kurir. */
    public function scopeForCourier(Builder $query, int $courierId): Builder
    {
        return $query->where(fn (Builder $q) => $q
            ->where('pickup_courier_id', $courierId)
            ->orWhere('delivery_courier_id', $courierId));
    }

    // ---- Helper ----
    public function isDelivery(): bool
    {
        return $this->service_type === ServiceType::Delivery;
    }

    public function isDropoff(): bool
    {
        return $this->service_type === ServiceType::Dropoff;
    }

    /** Label status sesuai jenis layanan. */
    public function statusLabel(): string
    {
        return $this->status->labelFor($this->service_type);
    }

    /** URL aman bukti pembayaran (lewat route terotorisasi, tidak butuh `storage:link`). */
    public function paymentProofUrl(): ?string
    {
        return $this->payment_proof ? route('payment-proof.show', $this) : null;
    }

    /** Nama zona ongkir: snapshot jarak peta; pesanan lama memakai relasi zona. */
    public function zoneLabel(): ?string
    {
        if ($this->shipping_zone_label) {
            return $this->shipping_zone_label;
        }

        return $this->relationLoaded('zone') ? $this->zone?->name : null;
    }

    /** URL aman foto bukti penerimaan (route terotorisasi). */
    public function deliveryProofUrl(): ?string
    {
        return $this->delivery_proof ? route('delivery-proof.show', $this) : null;
    }

    public function mapsUrl(): ?string
    {
        return $this->pickup_lat !== null && $this->pickup_lng !== null
            ? 'https://www.google.com/maps?q='.$this->pickup_lat.','.$this->pickup_lng
            : null;
    }

    public function isLocked(): bool
    {
        return $this->status->isFinal();
    }

    public function isPaid(): bool
    {
        return $this->payment_status === PaymentStatus::Paid;
    }

    public function isPendingVerification(): bool
    {
        return $this->payment_status === PaymentStatus::PendingVerification;
    }

    public function isWeighed(): bool
    {
        return $this->status->isWeighed();
    }

    /** Subtotal item (tanpa ongkir). */
    public function itemsTotal(): int
    {
        return (int) $this->items->sum('subtotal');
    }
}