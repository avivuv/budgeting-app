<?php

declare(strict_types=1);

namespace App\Notifications\Channels;

use App\Models\User;
use App\Services\Telegram\TelegramNotificationService;
use Illuminate\Notifications\Notification;

class TelegramChannel
{
    public function __construct(private readonly TelegramNotificationService $telegram) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if ($notifiable instanceof User) {
            $this->telegram->send($notifiable, $notification);
        }
    }
}
