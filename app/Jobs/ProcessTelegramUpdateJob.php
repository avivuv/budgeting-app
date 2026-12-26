<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\Telegram\TelegramUpdateService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessTelegramUpdateJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    /** @var list<int> */
    public array $backoff = [10, 30, 60];

    public function __construct(public readonly int $updateId)
    {
        $this->onQueue(config('telegram.queue'));
    }

    public function handle(TelegramUpdateService $updates): void
    {
        $updates->process($this->updateId);
    }
}
