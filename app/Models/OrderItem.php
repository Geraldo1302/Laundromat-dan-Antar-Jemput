<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['order_id', 'service_id', 'quantity_or_weight', 'price_per_unit', 'subtotal'])]
class OrderItem extends Model
{
    protected function casts(): array
    {
        return [
            'quantity_or_weight' => 'decimal:2',
            'price_per_unit' => 'integer',
            'subtotal' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /** Item per-kg yang belum ditimbang. */
    public function needsWeighing(): bool
    {
        return $this->service->isPerKg();
    }

    /** Tampilan jumlah: "3,5 kg" / "2 pcs" / "menunggu timbang". */
    public function quantityLabel(): string
    {
        $qty = (float) $this->quantity_or_weight;

        if ($this->service->isPerKg()) {
            return $qty > 0 ? rtrim(rtrim(number_format($qty, 2, ',', '.'), '0'), ',').' kg' : 'menunggu timbang';
        }

        return (int) $qty.' pcs';
    }
}
