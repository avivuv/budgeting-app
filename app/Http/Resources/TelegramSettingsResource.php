<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\DTOs\Telegram\TelegramSettingsData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TelegramSettingsData */
class TelegramSettingsResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'configured' => (bool) config('telegram.token') && (bool) config('telegram.username'),
            'bot_username' => (string) config('telegram.username'), 'linked' => $this->user->telegram_user_id !== null,
            'telegram_user_id' => $this->user->telegram_user_id, 'notifications_enabled' => $this->user->telegram_notifications_enabled,
            'default_family_id' => $this->user->telegram_default_family_id, 'can_manage' => $this->canManage,
            'auto_save' => $this->autoSave, 'group_show_balance' => $this->groupShowBalance,
            'groups' => TelegramGroupResource::collection($this->groups),
        ];
    }
}
