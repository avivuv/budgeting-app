<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Telegram;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TelegramLinkRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['purpose' => ['required', Rule::in(['private', 'group'])]];
    }
}
