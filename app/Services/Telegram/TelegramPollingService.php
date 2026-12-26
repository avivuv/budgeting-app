<?php

declare(strict_types=1);

namespace App\Services\Telegram;

use App\Clients\Telegram\TelegramClient;
use Illuminate\Support\Facades\Cache;

class TelegramPollingService
{
    public function __construct(private readonly TelegramClient $client, private readonly TelegramUpdateService $updates) {}

    public function checkMode(): void
    {
        if (data_get($this->client->call('getWebhookInfo'), 'url', '') !== '') {
            throw new \RuntimeException('Webhook masih aktif. Jalankan telegram:delete-webhook sebelum polling.');
        }
    }

    public function batch(int $timeout = 25): void
    {
        $key = 'telegram:offset:'.hash('sha256', (string) config('telegram.token'));
        $offset = (int) Cache::get($key, 0);
        $updates = $this->client->call('getUpdates', ['offset' => $offset, 'timeout' => $timeout, 'allowed_updates' => ['message', 'callback_query', 'my_chat_member']]);
        if (! is_array($updates)) {
            return;
        }
        foreach ($updates as $update) {
            if (! is_array($update) || ! is_int($update['update_id'] ?? null) || $update['update_id'] < 0) {
                continue;
            }
            $this->updates->accept($update);
            $offset = max($offset, $update['update_id'] + 1);
            Cache::forever($key, $offset);
        }
    }
}
