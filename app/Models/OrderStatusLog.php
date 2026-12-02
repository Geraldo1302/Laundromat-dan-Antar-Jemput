<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['order_id', 'status', 'description', 'updated_by'])]
class OrderStatusLog extends Model
{
    /** Tabel hanya punya created_at (log tidak pernah di-update). */
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['status' => OrderStatus::class, 'created_at' => 'datetime'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
