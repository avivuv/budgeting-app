<?php

declare(strict_types=1);

namespace App\Services\Telegram;

use App\Models\User;
use App\Repositories\Contracts\FamilyRepositoryInterface;
use App\Repositories\Contracts\TelegramRepositoryInterface;
use App\Services\Tenancy\TenantContext;
use Illuminate\Notifications\Notification;

class TelegramNotificationService
{
    public function __construct(private readonly TelegramRepositoryInterface $telegram, private readonly FamilyRepositoryInterface $families, private readonly TelegramDeliveryService $delivery, private readonly TenantContext $tenant) {}

    public function send(User $user, Notification $notification): void
    {
        if (! config('telegram.token') || ! method_exists($notification, 'toArray')) {
            return;
        }
        $data = $notification->toArray($user);
        if (! is_array($data) || ! is_int($data['family_id'] ?? null)) {
            return;
        }
        $family = $this->families->findForMember($data['family_id'], $user);
        if (! $family || $family->isSuspended()) {
            return;
        }
        $text = $family->name."\n".(string) ($data['title'] ?? '')."\n".(string) ($data['message'] ?? '');
        $key = hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));
        $this->tenant->run($family, function () use ($family, $user, $text, $key): void {
            if ($user->telegram_chat_id !== null && $user->telegram_notifications_enabled) {
                $this->delivery->message($user->telegram_chat_id, $text, familyId: $family->id, userId: $user->id, key: 'notice:user:'.$user->id.':'.$key);
            }
            foreach ($this->telegram->groups() as $group) {
                if ($group->is_active) {
                    $this->delivery->message($group->chat_id, $text, familyId: $family->id, key: 'notice:group:'.$group->id.':'.$key);
                }
            }
        });
    }
}
