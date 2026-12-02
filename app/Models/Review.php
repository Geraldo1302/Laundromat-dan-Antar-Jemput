<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** MODUL II — rating & ulasan pelanggan untuk pesanan yang sudah selesai. */
#[Fillable(['rating', 'comment'])]
class Review extends Model
{
    protected function casts(): array
    {
        return ['rating' => 'integer'];
    }

    /** Samarkan nama untuk tampilan publik: "Andi Pratama" -> "Andi P." */
    public static function maskName(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [$name];
        $first = $parts[0];

        return count($parts) > 1 ? $first.' '.mb_strtoupper(mb_substr(end($parts), 0, 1)).'.' : $first;
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
