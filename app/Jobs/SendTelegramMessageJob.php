<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Clients\Telegram\TelegramApiException;
use App\Services\Telegram\TelegramDeliveryService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\RateLimited;

class SendTelegramMessageJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 100;

    public int $timeout = 60;

    public function __construct(public readonly int $outboxId, public readonly int $chatId)
    {
        $this->onQueue(config('telegram.queue'));
    }

    /** @return list<object> */
    public function middleware(): array
    {
        return [new RateLimited('telegram-global'), new RateLimited('telegram-chat')];
    }

    public function handle(TelegramDeliveryService $delivery): void
    {
        try {
            $delivery->send($this->outboxId);
        } catch (TelegramApiException $e) {
            if ($e->permanent) {
                $delivery->discard($this->outboxId, $this->chatId, $e->blocked);

                return;
            }
            if ($this->job !== null) {
                $this->release($e->retryAfter ?: 30);

                return;
            }
            throw $e;
        }
    }
}
