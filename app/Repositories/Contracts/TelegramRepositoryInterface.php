<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Family;
use App\Models\TelegramChat;
use App\Models\TelegramDraft;
use App\Models\TelegramLinkCode;
use App\Models\TelegramOutbox;
use App\Models\TelegramUpdate;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface TelegramRepositoryInterface
{
    public function user(int $id): ?User;

    public function lockUser(int $id): ?User;

    public function userByTelegram(int $id): ?User;

    /** @param array<string, mixed> $attributes */
    public function updateUser(User $user, array $attributes): void;

    public function unlink(User $user): void;

    public function revokeDrafts(int $userId): void;

    /** @return Collection<int, Family> */
    public function revocationFamilies(User $user): Collection;

    public function cleanupDrafts(): void;

    public function createCode(User $user, string $hash, string $purpose, ?int $familyId): void;

    public function lockCode(string $hash): ?TelegramLinkCode;

    public function findCode(string $hash): ?TelegramLinkCode;

    public function consumeCode(TelegramLinkCode $code): void;

    public function resolveChat(int $chatId): ?TelegramChat;

    public function bindChat(int $chatId, string $title): TelegramChat;

    /** @return Collection<int, TelegramChat> */
    public function groups(): Collection;

    public function deleteGroup(int $id): void;

    public function deactivateChat(int $chatId): void;

    /** @param array<string, mixed> $update */
    public function acceptUpdate(string $botKey, array $update): TelegramUpdate;

    public function lockUpdate(int $id): ?TelegramUpdate;

    public function finishUpdate(TelegramUpdate $update): void;

    /** @param array<string, mixed> $attributes */
    public function createDraft(array $attributes): TelegramDraft;

    public function resolveDraft(string $id): ?TelegramDraft;

    public function resolveReply(int $chatId, int $messageId): ?TelegramDraft;

    public function lockDraft(string $id): TelegramDraft;

    public function receiptDraft(int $receiptId): ?TelegramDraft;

    /** @param array<string, mixed> $attributes */
    public function updateDraft(TelegramDraft $draft, array $attributes): void;

    /** @param array<string, mixed> $attributes */
    public function enqueue(array $attributes): TelegramOutbox;

    public function lockDelivery(int $id): ?TelegramOutbox;

    public function finishDelivery(TelegramOutbox $outbox, ?int $messageId): void;

    public function cleanup(): void;

    public function latestOwn(int $userId): ?Transaction;
}
