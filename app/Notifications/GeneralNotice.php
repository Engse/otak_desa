<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** Notifikasi database untuk staff (lonceng): berita, dokumen, tugas, pengaduan, dll. */
class GeneralNotice extends Notification
{
    public function __construct(
        public string $title,
        public string $message,
        public ?string $url = null,
        public string $kind = 'info',
    ) {
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
            'kind' => $this->kind,
        ];
    }
}
