<?php

declare(strict_types=1);

namespace App\Services\Telegram;

use App\Clients\Telegram\TelegramClient;
use App\Jobs\SendTelegramMessageJob;
use App\Models\TelegramDraft;
use App\Repositories\Contracts\FamilyRepositoryInterface;
use App\Repositories\Contracts\TelegramRepositoryInterface;
use App\Services\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;

class TelegramDeliveryService
{
    public function __construct(
        private readonly TelegramRepositoryInterface $telegram,
        private readonly FamilyRepositoryInterface $families,
        private readonly TenantContext $tenant,
        private readonly TelegramClient $client,
    ) {}

    /** @param array<string, mixed> $extra */
    public function message(int $chatId, string $text, array $extra = [], ?TelegramDraft $draft = null, ?int $familyId = null, ?int $userId = null, ?string $key = null): void
    {
        $this->queue($chatId, 'sendMessage', ['text' => mb_substr($text, 0, 4000), ...$extra], $draft, $familyId, $userId, $key);
    }

    /** @param array<string, mixed> $payload */
    public function queue(int $chatId, string $method, array $payload, ?TelegramDraft $draft = null, ?int $familyId = null, ?int $userId = null, ?string $key = null): void
    {
        $draftId = null;
        if ($draft !== null) {
            $draftId = $draft->id;
            $familyId = $draft->family_id;
            $userId = $draft->user_id;
        }
        $outbox = $this->telegram->enqueue([
            'chat_id' => $chatId, 'method' => $method, 'payload' => $payload,
            'draft_id' => $draftId, 'target_family_id' => $familyId,
            'target_user_id' => $userId, 'delivery_key' => $key,
        ]);
        if ($outbox->sent_at === null) {
            SendTelegramMessageJob::dispatch($outbox->id, $chatId)->afterCommit();
        }
    }

    public function send(int $id): void
    {
        DB::transaction(function () use ($id): void {
            $outbox = $this->telegram->lockDelivery($id);
            if (! $outbox || $outbox->sent_at !== null) {
                return;
            }
            $family = $outbox->target_family_id ? $this->families->find($outbox->target_family_id) : null;
            $user = $outbox->target_user_id ? $this->telegram->user($outbox->target_user_id) : null;
            $allowed = $outbox->target_family_id === null || ($family !== null && ! $family->isSuspended());
            if ($outbox->target_family_id !== null && $outbox->chat_id < 0) {
                $chat = $this->telegram->resolveChat($outbox->chat_id);
                if (! $chat || ! $chat->is_active || $chat->family_id !== $outbox->target_family_id) {
                    $allowed = false;
                }
            }
            if ($outbox->target_user_id !== null) {
                if (! $user || $user->telegram_user_id === null || ($family !== null && ! $this->families->findForMember($family->id, $user))) {
                    $allowed = false;
                }
            }
            if ($outbox->target_user_id !== null && $outbox->chat_id > 0) {
                if ($user === null || $user->telegram_chat_id !== $outbox->chat_id) {
                    $allowed = false;
                }
                if (str_starts_with((string) $outbox->getAttribute('delivery_key'), 'notice:')) {
                    if ($user === null || ! $user->telegram_notifications_enabled) {
                        $allowed = false;
                    }
                }
            }
            if (! $allowed) {
                $this->telegram->finishDelivery($outbox, null);

                return;
            }
            $result = $this->client->call($outbox->method, [...($outbox->method === 'answerCallbackQuery' ? [] : ['chat_id' => $outbox->chat_id]), ...$outbox->payload]);
            $messageId = is_array($result) && is_int($result['message_id'] ?? null) ? $result['message_id'] : null;
            if ($family) {
                $this->tenant->run($family, fn () => $this->telegram->finishDelivery($outbox, $messageId));
            } else {
                $this->telegram->finishDelivery($outbox, null);
            }
        });
    }

    public function discard(int $id, int $chatId, bool $blocked): void
    {
        DB::transaction(function () use ($id, $chatId, $blocked): void {
            $outbox = $this->telegram->lockDelivery($id);
            if ($outbox && $outbox->sent_at === null) {
                $this->telegram->finishDelivery($outbox, null);
            }
            if ($blocked) {
                $this->telegram->deactivateChat($chatId);
            }
        });
    }
}
