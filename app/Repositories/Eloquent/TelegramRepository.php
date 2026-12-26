<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\Scopes\FamilyScope;
use App\Models\TelegramChat;
use App\Models\TelegramDraft;
use App\Models\TelegramLinkCode;
use App\Models\TelegramOutbox;
use App\Models\TelegramUpdate;
use App\Models\Transaction;
use App\Models\User;
use App\Repositories\Contracts\TelegramRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class TelegramRepository implements TelegramRepositoryInterface
{
    public function user(int $id): ?User
    {
        return User::query()->find($id);
    }

    public function lockUser(int $id): ?User
    {
        return User::query()->lockForUpdate()->find($id);
    }

    public function findCode(string $hash): ?TelegramLinkCode
    {
        return TelegramLinkCode::query()->where('code_hash', $hash)->first();
    }

    public function userByTelegram(int $id): ?User
    {
        return User::query()->where('telegram_user_id', $id)->first();
    }

    public function updateUser(User $user, array $attributes): void
    {
        $user->forceFill($attributes)->save();
    }

    public function unlink(User $user): void
    {
        $this->updateUser($user, ['telegram_user_id' => null, 'telegram_chat_id' => null, 'telegram_default_family_id' => null]);
        TelegramLinkCode::query()->where('user_id', $user->id)->delete();
    }

    public function revokeDrafts(int $userId): void
    {
        TelegramDraft::query()->where('user_id', $userId)->where('status', 'pending')->update(['status' => 'cancelled']);
    }

    public function revocationFamilies(User $user): Collection
    {
        return $user->families()->withTrashed()->get();
    }

    public function createCode(User $user, string $hash, string $purpose, ?int $familyId): void
    {
        TelegramLinkCode::query()->create(['user_id' => $user->id, 'code_hash' => $hash, 'purpose' => $purpose, 'target_family_id' => $familyId, 'expires_at' => now()->addMinutes(15)]);
    }

    public function lockCode(string $hash): ?TelegramLinkCode
    {
        return TelegramLinkCode::query()->where('code_hash', $hash)->lockForUpdate()->first();
    }

    public function consumeCode(TelegramLinkCode $code): void
    {
        $code->delete();
    }

    public function resolveChat(int $chatId): ?TelegramChat
    {
        // BR-I07: chat_id determines the family before setting TenantContext.
        return TelegramChat::withoutGlobalScope(FamilyScope::class)->where('chat_id', $chatId)->first();
    }

    public function bindChat(int $chatId, string $title): TelegramChat
    {
        return TelegramChat::query()->updateOrCreate(['chat_id' => $chatId], ['title' => mb_substr($title, 0, 255), 'is_active' => true]);
    }

    public function groups(): Collection
    {
        return TelegramChat::query()->orderBy('title')->get();
    }

    public function deleteGroup(int $id): void
    {
        TelegramChat::query()->findOrFail($id)->delete();
    }

    public function deactivateChat(int $chatId): void
    {
        $chat = $this->resolveChat($chatId);
        if ($chat) {
            $chat->forceFill(['is_active' => false])->save();
        }
        User::query()->where('telegram_chat_id', $chatId)->update(['telegram_chat_id' => null]);
    }

    public function acceptUpdate(string $botKey, array $update): TelegramUpdate
    {
        return TelegramUpdate::query()->firstOrCreate(['bot_key' => $botKey, 'update_id' => $update['update_id']], ['payload' => $update]);
    }

    public function lockUpdate(int $id): ?TelegramUpdate
    {
        return TelegramUpdate::query()->lockForUpdate()->find($id);
    }

    public function finishUpdate(TelegramUpdate $update): void
    {
        $update->forceFill(['processed_at' => now()])->save();
    }

    public function createDraft(array $attributes): TelegramDraft
    {
        return TelegramDraft::query()->create($attributes);
    }

    public function resolveDraft(string $id): ?TelegramDraft
    {
        // BR-I07: callback credential determines its family; caller checks actor and chat.
        return TelegramDraft::withoutGlobalScope(FamilyScope::class)->find($id);
    }

    public function resolveReply(int $chatId, int $messageId): ?TelegramDraft
    {
        // BR-I07: resolve an incoming reply to its family before any tenant data is read.
        return TelegramDraft::withoutGlobalScope(FamilyScope::class)->where('chat_id', $chatId)->where('message_id', $messageId)->first();
    }

    public function lockDraft(string $id): TelegramDraft
    {
        return TelegramDraft::query()->lockForUpdate()->findOrFail($id);
    }

    public function receiptDraft(int $receiptId): ?TelegramDraft
    {
        return TelegramDraft::query()->where('receipt_id', $receiptId)->first();
    }

    public function updateDraft(TelegramDraft $draft, array $attributes): void
    {
        $draft->forceFill($attributes)->save();
    }

    public function enqueue(array $attributes): TelegramOutbox
    {
        if (isset($attributes['delivery_key'])) {
            return TelegramOutbox::query()->firstOrCreate(['delivery_key' => $attributes['delivery_key']], $attributes);
        }

        return TelegramOutbox::query()->create($attributes);
    }

    public function lockDelivery(int $id): ?TelegramOutbox
    {
        return TelegramOutbox::query()->lockForUpdate()->find($id);
    }

    public function finishDelivery(TelegramOutbox $outbox, ?int $messageId): void
    {
        $outbox->forceFill(['sent_at' => now()])->save();
        if ($outbox->draft_id && $messageId !== null) {
            $draft = TelegramDraft::query()->find($outbox->draft_id);
            if ($draft) {
                $this->updateDraft($draft, ['message_id' => $messageId]);
            }
        }
    }

    public function cleanup(): void
    {
        TelegramUpdate::query()->whereNotNull('processed_at')->where('updated_at', '<', now()->subDay())->delete();
        TelegramLinkCode::query()->where('expires_at', '<', now())->delete();
        TelegramOutbox::query()->whereNotNull('sent_at')->where('updated_at', '<', now()->subDays(30))->delete();
    }

    public function cleanupDrafts(): void
    {
        TelegramDraft::query()->whereIn('status', ['pending', 'cancelled'])->where('expires_at', '<', now()->subDay())->delete();
    }

    public function latestOwn(int $userId): ?Transaction
    {
        return Transaction::query()->where('created_by', $userId)->latest('created_at')->latest('id')->first();
    }
}
