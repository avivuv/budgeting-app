<?php

declare(strict_types=1);

namespace App\Services\Telegram;

use App\DTOs\Telegram\TelegramSettingsData;
use App\Exceptions\Telegram\TelegramRuleException;
use App\Models\User;
use App\Repositories\Contracts\FamilyRepositoryInterface;
use App\Repositories\Contracts\TelegramRepositoryInterface;
use App\Services\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class TelegramSettingsService
{
    public function __construct(private readonly TelegramRepositoryInterface $telegram, private readonly FamilyRepositoryInterface $families, private readonly TenantContext $tenant) {}

    public function status(User $user): TelegramSettingsData
    {
        $family = $this->tenant->has() ? $this->tenant->get() : null;
        $canManage = $family && ($this->families->roleOf($family, $user)?->canManage() ?? false);

        return new TelegramSettingsData($user, $family ? $this->telegram->groups() : new Collection, $canManage, (bool) data_get($family?->settings, 'telegram.auto_save', false), (bool) data_get($family?->settings, 'group_show_balance', false));
    }

    /** @param array<string, bool> $input */
    public function update(User $user, array $input): TelegramSettingsData
    {
        return DB::transaction(function () use ($user, $input): TelegramSettingsData {
            if (array_key_exists('auto_save', $input) || array_key_exists('group_show_balance', $input)) {
                if (! $this->tenant->has() || ! ($this->families->roleOf($this->tenant->get(), $user)?->canManage() ?? false)) {
                    throw new TelegramRuleException('forbidden');
                }
                $family = $this->tenant->get();
                $settings = $family->settings ?? [];
                if (isset($input['auto_save'])) {
                    data_set($settings, 'telegram.auto_save', $input['auto_save']);
                }
                if (isset($input['group_show_balance'])) {
                    $settings['group_show_balance'] = $input['group_show_balance'];
                }
                $this->families->update($family, ['settings' => $settings]);
            }
            if (isset($input['notifications_enabled'])) {
                $this->telegram->updateUser($user, ['telegram_notifications_enabled' => $input['notifications_enabled']]);
            }

            return $this->status($user);
        });
    }

    public function deleteGroup(User $user, int $id): void
    {
        if (! $this->tenant->has() || ! ($this->families->roleOf($this->tenant->get(), $user)?->canManage() ?? false)) {
            throw new TelegramRuleException('forbidden');
        }
        $this->telegram->deleteGroup($id);
    }
}
