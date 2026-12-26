<?php

declare(strict_types=1);

namespace App\Services\Telegram;

use App\Clients\Telegram\TelegramClient;
use App\DTOs\Telegram\TelegramContextData;
use App\Enums\ReceiptStatus;
use App\Exceptions\Telegram\TelegramRuleException;
use App\Models\Receipt;
use App\Repositories\Contracts\TelegramRepositoryInterface;
use App\Services\Receipt\ReceiptService;
use App\Support\Money\MoneyFormatter;

class TelegramReceiptService
{
    public function __construct(
        private readonly TelegramClient $client, private readonly ReceiptService $receipts,
        private readonly TelegramDraftService $drafts, private readonly TelegramDeliveryService $delivery,
        private readonly TelegramRepositoryInterface $telegram,
    ) {}

    /** @param array<string, mixed> $file */
    public function receive(TelegramContextData $context, array $file, int $messageId): void
    {
        if (! is_string($file['file_id'] ?? null) || ($file['file_size'] ?? 0) > (int) config('receipt.max_file_mb') * 1024 * 1024) {
            throw new TelegramRuleException('file_invalid');
        }
        $temp = $this->client->download($file['file_id']);
        try {
            $receipt = $this->receipts->store($temp, is_string($file['file_name'] ?? null) ? $file['file_name'] : 'struk.jpg', $context->user, $context->chatId, $messageId);
        } finally {
            @unlink($temp);
        }
        $this->drafts->create($context, ['type' => 'expense', 'amount' => null, 'date' => now($context->family->timezone)->toDateString(), 'wallet_id' => null, 'category_id' => null, 'source' => 'receipt', 'tags' => []], $receipt->id);
        $this->delivery->message($context->chatId, __('telegram.receipt_wait', ['url' => url('/receipts/'.$receipt->id)]), familyId: $context->family->id, userId: $context->user->id);
    }

    public function ready(int $familyId, int $receiptId): void
    {
        $this->receipts->forQueued($familyId, $receiptId, function (Receipt $receipt): void {
            if ($receipt->telegram_chat_id === null) {
                return;
            }
            $draft = $this->telegram->receiptDraft($receipt->id);
            if (! $draft || $draft->status !== 'pending') {
                return;
            }
            $url = url('/receipts/'.$receipt->id);
            if ($receipt->status !== ReceiptStatus::Parsed) {
                if (! $receipt->status->isReading()) {
                    $this->delivery->message($draft->chat_id, __('telegram.receipt_failed', ['url' => $url]), $this->reviewLink($url), $draft);
                }

                return;
            }
            $this->telegram->updateDraft($draft, ['payload' => [
                'type' => 'expense', 'source' => 'receipt', 'amount' => $receipt->total,
                'date' => $receipt->receipt_date?->toDateString(), 'wallet_id' => $receipt->suggested_wallet_id,
                'category_id' => $receipt->suggested_category_id, 'note' => $receipt->merchant, 'tags' => [],
            ], 'expires_at' => now()->addMinutes(10)]);
            $this->delivery->message($draft->chat_id, __('telegram.receipt_ready', ['merchant' => $receipt->merchant ?? 'Struk', 'amount' => MoneyFormatter::format($receipt->total ?? 0), 'url' => $url]), $this->reviewLink($url), familyId: $draft->family_id, userId: $draft->user_id);
            $this->drafts->show($draft);
        });
    }

    /** @return array<string, mixed> */
    private function reviewLink(string $url): array
    {
        // Telegram only accepts public HTTP(S) URLs; local .test URLs remain readable text.
        $buttons = [[['text' => 'Tinjau struk', 'url' => $url]]];

        return str_starts_with($url, 'https://') ? ['reply_markup' => ['inline_keyboard' => $buttons]] : [];
    }
}
