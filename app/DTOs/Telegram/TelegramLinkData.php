<?php

declare(strict_types=1);

namespace App\DTOs\Telegram;

use Spatie\LaravelData\Data;

class TelegramLinkData extends Data
{
    public function __construct(public string $code, public string $expiresAt, public ?string $url, public ?string $qrSvg) {}
}
