<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Notifications\Notification;

/** Notifikasi sederhana terkait pesanan (disimpan di tabel notifications, tampil di ikon lonceng). */
class OrderAlert extends Notification
{
    public function __construct(
        private readonly Order $order,
        private readonly string $title,
        private readonly string $message,
        private readonly string $url,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'order_code' => $this->order->order_code,
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
        ];
    }
}
