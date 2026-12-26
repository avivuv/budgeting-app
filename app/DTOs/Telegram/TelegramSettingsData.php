<?php

declare(strict_types=1);

namespace App\DTOs\Telegram;

use App\Models\TelegramChat;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Spatie\LaravelData\Data;

class TelegramSettingsData extends Data
{
    /** @param Collection<int, TelegramChat> $groups */
    public function __construct(public User $user, public Collection $groups, public bool $canManage, public bool $autoSave, public bool $groupShowBalance) {}
}
