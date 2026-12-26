<?php

declare(strict_types=1);

namespace App\Clients\Telegram;

use RuntimeException;

class TelegramApiException extends RuntimeException
{
    public function __construct(public readonly int $retryAfter = 0, public readonly bool $blocked = false, public readonly bool $permanent = false)
    {
        parent::__construct('Layanan Telegram belum dapat memproses permintaan.');
    }
}
