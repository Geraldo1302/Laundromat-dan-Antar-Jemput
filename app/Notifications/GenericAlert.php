<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** Notifikasi umum (judul, pesan, tautan) untuk ikon lonceng. */
class GenericAlert extends Notification
{
    public function __construct(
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
        return ['title' => $this->title, 'message' => $this->message, 'url' => $this->url];
    }
}
