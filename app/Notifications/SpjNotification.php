<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class SpjNotification extends Notification
{
    public function __construct(
        public string $title,
        public string $body,
        public ?string $url = null
    ) {}

    /**
     * Channel pengiriman: hanya Web Push (notifikasi ke hape/browser).
     * Sengaja TIDAK memakai channel 'database', karena relasi
     * notifications() di model User sudah dipakai sistem notifikasi sendiri.
     */
    public function via($notifiable): array
    {
        return [WebPushChannel::class];
    }

    public function toWebPush($notifiable, $notification): WebPushMessage
    {
        return (new WebPushMessage)
            ->title($this->title)
            ->icon($this->ikon())
            ->body($this->body)
            ->data(['url' => $this->url ?? url('/')]);
    }

    /**
     * Ikon notifikasi: Logo-Sipur-mini.png di folder public.
     * Dicari otomatis di beberapa lokasi umum; kalau file-nya ada di folder
     * lain, tambahkan path-nya di daftar di bawah.
     */
    protected function ikon(): string
    {
        $kandidat = [
            'assets/images/Logo-Sipur-mini.png',
            'assets/img/Logo-Sipur-mini.png',
            'images/Logo-Sipur-mini.png',
            'img/Logo-Sipur-mini.png',
            'assets/Logo-Sipur-mini.png',
            'Logo-Sipur-mini.png',
        ];

        foreach ($kandidat as $path) {
            if (file_exists(public_path($path))) {
                return asset($path);
            }
        }

        return asset($kandidat[0]);
    }
}