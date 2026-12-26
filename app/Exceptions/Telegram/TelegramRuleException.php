<?php

declare(strict_types=1);

namespace App\Exceptions\Telegram;

use App\Exceptions\DomainException;

class TelegramRuleException extends DomainException
{
    public function __construct(private readonly string $key)
    {
        parent::__construct(__('telegram.'.$key));
    }

    public function status(): int
    {
        return $this->key === 'forbidden' ? 403 : 422;
    }

    public function userMessage(): string
    {
        return $this->getMessage();
    }
}
