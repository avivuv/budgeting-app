<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\TelegramChat;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TelegramChat */
class TelegramGroupResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'chat_id' => $this->chat_id, 'title' => $this->title, 'is_active' => $this->is_active];
    }
}
