<?php

declare(strict_types=1);

namespace App\Services\Telegram;

use App\DTOs\Telegram\TelegramContextData;
use App\Exceptions\Telegram\TelegramRuleException;
use App\Models\User;
use App\Repositories\Contracts\TelegramRepositoryInterface;
use App\Services\Family\FamilyService;
use App\Services\Tenancy\TenantContext;
use Spatie\Activitylog\Support\CauserResolver;

class TelegramContextService
{
    public function __construct(private readonly TelegramRepositoryInterface $telegram, private readonly FamilyService $families, private readonly TenantContext $tenant) {}

    /**
     * @template T
     *
     * @param  \Closure(): T  $callback
     * @return T
     */
    public function run(TelegramContextData $context, \Closure $callback): mixed
    {
        return $this->tenant->run($context->family, fn () => app(CauserResolver::class)->withCauser($context->user, $callback));
    }

    /** @return array<string, mixed> */
    public function familyKeyboard(User $user): array
    {
        $rows = [];
        foreach ($this->families->familiesOf($user) as $family) {
            if (! $family->isSuspended()) {
                $rows[] = [['text' => $family->name, 'callback_data' => 'family:'.$family->id]];
            }
        }

        return ['inline_keyboard' => $rows];
    }

    public function user(int $telegramId): User
    {
        return $this->telegram->userByTelegram($telegramId) ?? throw new TelegramRuleException('link_first');
    }

    public function resolve(int $telegramId, int $chatId, bool $group, ?int $familyId = null): TelegramContextData
    {
        $user = $this->user($telegramId);
        if ($group) {
            $chat = $this->telegram->resolveChat($chatId);
            if (! $chat?->is_active || ($familyId !== null && $familyId !== $chat->family_id)) {
                throw new TelegramRuleException('no_family');
            }
            $familyId = $chat->family_id;
        } else {
            if ($user->telegram_chat_id !== $chatId) {
                throw new TelegramRuleException('forbidden');
            }
            $familyId ??= $user->telegram_default_family_id;
        }
        if ($familyId === null) {
            throw new TelegramRuleException('no_family');
        }
        $family = $this->families->memberFamily($user, $familyId);
        if (! $family || $family->isSuspended()) {
            throw new TelegramRuleException('no_family');
        }

        return new TelegramContextData($user, $family, $chatId, $group);
    }

    public function canWrite(TelegramContextData $context): void
    {
        if (! ($this->families->roleOf($context->family, $context->user)?->canWrite() ?? false)) {
            throw new TelegramRuleException('forbidden');
        }
    }

    public function changeFamily(User $user, int $familyId): void
    {
        $family = $this->families->memberFamily($user, $familyId);
        if (! $family || $family->isSuspended()) {
            throw new TelegramRuleException('no_family');
        }
        $this->telegram->updateUser($user, ['telegram_default_family_id' => $familyId]);
    }
}
