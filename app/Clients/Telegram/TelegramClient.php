<?php

declare(strict_types=1);

namespace App\Clients\Telegram;

use App\Exceptions\Telegram\TelegramRuleException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class TelegramClient
{
    /** @param array<string, mixed> $parameters @return mixed */
    public function call(string $method, array $parameters = []): mixed
    {
        if (! config('telegram.token')) {
            throw new TelegramApiException;
        }
        try {
            $request = Http::timeout((int) config('telegram.timeout'))->connectTimeout(10);
            if (isset($parameters['document_base64'])) {
                $request = $request->attach('document', base64_decode($parameters['document_base64'], true) ?: '', 'laporan.pdf');
                unset($parameters['document_base64']);
                if (isset($parameters['reply_markup'])) {
                    $parameters['reply_markup'] = json_encode($parameters['reply_markup'], JSON_THROW_ON_ERROR);
                }
            }
            $response = $request->post('https://api.telegram.org/bot'.config('telegram.token').'/'.$method, $parameters);
        } catch (ConnectionException) {
            // Never propagate an HTTP exception whose URL contains the bot token.
            throw new TelegramApiException;
        }
        if (! $response->successful() || $response->json('ok') !== true) {
            if ($method === 'editMessageText' && $response->status() === 400 && str_contains((string) $response->json('description'), 'message is not modified')) {
                return true;
            }
            throw new TelegramApiException(min(86400, max(0, (int) $response->json('parameters.retry_after', 0))), $response->status() === 403, $response->status() >= 400 && $response->status() < 500 && $response->status() !== 429);
        }

        return $response->json('result');
    }

    public function download(string $fileId): string
    {
        $file = $this->call('getFile', ['file_id' => $fileId]);
        $path = $file['file_path'] ?? '';
        $max = (int) config('receipt.max_file_mb') * 1024 * 1024;
        if (! is_string($path) || ! preg_match('~^[a-zA-Z0-9_/-]+\.[a-zA-Z0-9]+$~D', $path) || str_contains($path, '..') || str_starts_with($path, '/') || ($file['file_size'] ?? 0) > $max) {
            throw new TelegramRuleException('file_invalid');
        }
        $temp = tempnam(sys_get_temp_dir(), 'tg-receipt-');
        if ($temp === false) {
            throw new TelegramApiException;
        }
        try {
            $response = Http::timeout(30)->connectTimeout(10)->withOptions(['stream' => true])->get('https://api.telegram.org/file/bot'.config('telegram.token').'/'.$path);
            if (! $response->successful()) {
                throw new TelegramApiException;
            }
            $body = $response->toPsrResponse()->getBody();
            $stream = fopen($temp, 'wb');
            if ($stream === false) {
                throw new TelegramApiException;
            }
            try {
                $bytes = 0;
                while (! $body->eof()) {
                    $chunk = $body->read(65536);
                    $bytes += strlen($chunk);
                    if ($bytes > $max) {
                        throw new TelegramRuleException('file_invalid');
                    }
                    fwrite($stream, $chunk);
                }
            } finally {
                fclose($stream);
            }

            return $temp;
        } catch (\Throwable $e) {
            @unlink($temp);
            if ($e instanceof ConnectionException) {
                throw new TelegramApiException;
            }
            throw $e;
        }
    }
}
