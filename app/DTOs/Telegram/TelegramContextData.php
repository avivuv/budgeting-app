<?php

declare(strict_types=1);

namespace App\DTOs\Telegram;

use App\Models\Family;
use App\Models\User;
use Spatie\LaravelData\Data;

class TelegramContextData extends Data
{
    public function __construct(public User $user, public Family $family, public int $chatId, public bool $isGroup) {}
}
