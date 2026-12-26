<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Clients\Telegram\TelegramClient;
use Illuminate\Console\Command;

class SetTelegramWebhookCommand extends Command
{
    protected $signature = 'telegram:set-webhook {url?}';

    protected $description = 'Pasang webhook Telegram dengan secret.';

    public function handle(TelegramClient $client): int
    {
        $url = $this->argument('url') ?: config('telegram.webhook_url') ?: url('/telegram/webhook');
        $secret = (string) config('telegram.webhook_secret');
        if (! is_string($url) || ! filter_var($url, FILTER_VALIDATE_URL) || parse_url($url, PHP_URL_SCHEME) !== 'https' || ! preg_match('/^[A-Za-z0-9_-]{1,256}$/D', $secret)) {
            $this->error('URL harus HTTPS dan TELEGRAM_WEBHOOK_SECRET harus valid (1–256 karakter A-Z, a-z, 0-9, _ atau -).');

            return self::FAILURE;
        }
        if (in_array(parse_url($url, PHP_URL_PATH), [null, '', '/'], true)) {
            $url = rtrim($url, '/').'/telegram/webhook';
        }
        $client->call('setWebhook', ['url' => $url, 'secret_token' => $secret, 'allowed_updates' => ['message', 'callback_query', 'my_chat_member']]);
        $this->info('Webhook Telegram dipasang.');

        return self::SUCCESS;
    }
}
