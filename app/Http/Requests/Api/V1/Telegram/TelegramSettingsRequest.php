<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Telegram;

use Illuminate\Foundation\Http\FormRequest;

class TelegramSettingsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['notifications_enabled' => ['sometimes', 'boolean'], 'auto_save' => ['sometimes', 'boolean'], 'group_show_balance' => ['sometimes', 'boolean']];
    }
}
