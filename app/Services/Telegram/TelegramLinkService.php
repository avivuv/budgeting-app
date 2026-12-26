<?php

declare(strict_types=1);

namespace App\Services\Telegram;

use App\DTOs\Telegram\TelegramLinkData;
use App\Exceptions\Telegram\TelegramRuleException;
use App\Models\User;
use App\Repositories\Contracts\FamilyRepositoryInterface;
use App\Repositories\Contracts\TelegramRepositoryInterface;
use App\Services\Tenancy\TenantContext;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TelegramLinkService
{
    public function __construct(private readonly TelegramRepositoryInterface $telegram, private readonly FamilyRepositoryInterface $families, private readonly TenantContext $tenant) {}

    public function create(User $user, string $purpose): TelegramLinkData
    {
        abort_unless(config('telegram.token') && config('telegram.username'), 503, __('telegram.unavailable'));
        $family = $purpose === 'group' && $this->tenant->has() ? $this->tenant->get() : null;
        if ($purpose === 'group' && (! $family || ! ($this->families->roleOf($family, $user)?->canManage() ?? false))) {
            throw new TelegramRuleException('forbidden');
        }
        $code = Str::random(32);
        $this->telegram->createCode($user, hash('sha256', $code), $purpose, $family?->id);
        $url = $purpose === 'private' ? 'https://t.me/'.config('telegram.username').'?start='.$code : null;
        $svg = $url ? (new Writer(new ImageRenderer(new RendererStyle(200), new SvgImageBackEnd)))->writeString($url) : null;

        return new TelegramLinkData($code, now()->addMinutes(15)->toIso8601String(), $url, $svg);
    }

    public function redeem(string $rawCode, int $telegramId, int $chatId, bool $group, string $title): void
    {
        DB::transaction(function () use ($rawCode, $telegramId, $chatId, $group, $title): void {
            $hash = hash('sha256', $rawCode);
            $candidate = $this->telegram->findCode($hash);
            if (! $candidate) {
                throw new TelegramRuleException('invalid_code');
            }
            // Match unlink's lock order: user first, then one-use credentials.
            $owner = $this->telegram->lockUser($candidate->user_id);
            $code = $this->telegram->lockCode($hash);
            if (! $code || $code->expires_at->isPast() || $code->purpose !== ($group ? 'group' : 'private')) {
                throw new TelegramRuleException('invalid_code');
            }
            if (! $owner) {
                throw new TelegramRuleException('invalid_code');
            }
            $boundUser = $this->telegram->userByTelegram($telegramId);
            if ($group) {
                $family = $code->target_family_id ? $this->families->findForMember($code->target_family_id, $owner) : null;
                if ($boundUser?->id !== $owner->id || ! $family || $family->isSuspended() || ! ($this->families->roleOf($family, $owner)?->canManage() ?? false)) {
                    throw new TelegramRuleException('forbidden');
                }
                $existing = $this->telegram->resolveChat($chatId);
                if ($existing && $existing->family_id !== $family->id) {
                    throw new TelegramRuleException('already_linked');
                }
                $this->tenant->run($family, fn () => $this->telegram->bindChat($chatId, $title));
            } else {
                if ($chatId !== $telegramId || ($boundUser && $boundUser->id !== $owner->id) || ($owner->telegram_user_id !== null && $owner->telegram_user_id !== $telegramId)) {
                    throw new TelegramRuleException('already_linked');
                }
                $first = $this->families->forUser($owner)->first(fn ($family) => ! $family->isSuspended());
                $this->telegram->updateUser($owner, ['telegram_user_id' => $telegramId, 'telegram_chat_id' => $chatId, 'telegram_default_family_id' => $owner->telegram_default_family_id ?? $first?->id]);
            }
            $this->telegram->consumeCode($code);
        });
    }

    public function unlink(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $locked = $this->telegram->lockUser($user->id);
            if (! $locked) {
                return;
            }
            foreach ($this->telegram->revocationFamilies($locked) as $family) {
                $this->tenant->run($family, fn () => $this->telegram->revokeDrafts($user->id));
            }
            $this->telegram->unlink($locked);
        });
    }
}
