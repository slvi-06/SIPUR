<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification as BaseNotification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * Pembungkus web push SIPUR.
 * Hanya dikirim lewat WebPushChannel; data lonceng tetap disimpan
 * oleh NotificationService ke tabel notifikasi milik SIPUR sendiri.
 */
class SipurWebPush extends BaseNotification
{
    public function __construct(
        public string $title,
        public string $body,
        public string $url = '/dashboard'
    ) {
    }

    public function via($notifiable): array
    {
        return [WebPushChannel::class];
    }

    public function toWebPush($notifiable, $notification): WebPushMessage
    {
        return (new WebPushMessage)
            ->title($this->title)
            ->body($this->body)
            ->data(['url' => $this->url]);
    }
}