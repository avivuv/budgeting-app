<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Telegram\TelegramPollingService;
use Illuminate\Console\Command;

class PollTelegramCommand extends Command
{
    protected $signature = 'telegram:poll {--once : Ambil satu batch tanpa long polling}';

    protected $description = 'Terima update Telegram melalui polling.';

    public function handle(TelegramPollingService $polling): int
    {
        $polling->checkMode();
        do {
            $polling->batch($this->option('once') ? 0 : 25);
        } while (! $this->option('once'));

        return self::SUCCESS;
    }
}
