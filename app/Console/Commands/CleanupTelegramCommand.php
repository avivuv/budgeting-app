<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Telegram\TelegramUpdateService;
use Illuminate\Console\Command;

class CleanupTelegramCommand extends Command
{
    protected $signature = 'telegram:cleanup';

    protected $description = 'Bersihkan update, kode dan draft Telegram yang kedaluwarsa.';

    public function handle(TelegramUpdateService $updates): int
    {
        $updates->cleanup();

        return self::SUCCESS;
    }
}
