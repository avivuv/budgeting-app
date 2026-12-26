<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Clients\Telegram\TelegramClient;
use Illuminate\Console\Command;

class DeleteTelegramWebhookCommand extends Command
{
    protected $signature = 'telegram:delete-webhook';

    protected $description = 'Hapus webhook agar bot dapat memakai polling.';

    public function handle(TelegramClient $client): int
    {
        $client->call('deleteWebhook', ['drop_pending_updates' => false]);
        $this->info('Webhook dihapus; update tertunda tetap disimpan.');

        return self::SUCCESS;
    }
}
