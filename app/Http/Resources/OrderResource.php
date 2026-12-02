<?php

namespace App\Http\Resources;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Order */
class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'order_code' => $this->order_code,
            'service_type' => ['value' => $this->service_type->value, 'label' => $this->service_type->label()],
            'status' => ['value' => $this->status->value, 'label' => $this->statusLabel(), 'tone' => $this->status->tone()],
            'is_locked' => $this->isLocked(),
            'is_weighed' => $this->isWeighed(),
            'pickup_address' => $this->pickup_address,
            'pickup_lat' => $this->pickup_lat,
            'pickup_lng' => $this->pickup_lng,
            'pickup_schedule' => $this->pickup_schedule->toIso8601String(),
            'notes' => $this->notes,
            'delivery_fee' => $this->delivery_fee,
            'total_price' => $this->total_price,
            'payment' => [
                'method' => $this->payment_method->value,
                'method_label' => $this->payment_method->label(),
                'status' => $this->payment_status->value,
                'status_label' => $this->payment_status->label(),
                'paid_at' => $this->paid_at?->toIso8601String(),
            ],
            'zone' => $this->zoneLabel(),
            'distance_km' => $this->distance_km,
            'has_delivery_proof' => (bool) $this->delivery_proof,
            'customer' => $this->whenLoaded('customer', fn () => [
                'name' => $this->customer->name,
                'phone' => $this->customer->phone,
            ]),
            'pickup_courier' => $this->whenLoaded('pickupCourier', fn () => $this->pickupCourier?->name),
            'delivery_courier' => $this->whenLoaded('deliveryCourier', fn () => $this->deliveryCourier?->name),
            'handled_by' => $this->whenLoaded('handler', fn () => $this->handler?->name),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($i) => [
                'id' => $i->id,
                'service' => $i->service->name,
                'unit' => $i->service->unit->value,
                'quantity_or_weight' => (float) $i->quantity_or_weight,
                'quantity_label' => $i->quantityLabel(),
                'price_per_unit' => $i->price_per_unit,
                'subtotal' => $i->subtotal,
            ])->values()),
            'timeline' => $this->whenLoaded('logs', fn () => $this->logs->map(fn ($l) => [
                'status' => $l->status->value,
                'label' => $l->status->labelFor($this->service_type),
                'description' => $l->description,
                'at' => $l->created_at->toIso8601String(),
            ])->values()),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
