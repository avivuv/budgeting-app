<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\DTOs\Telegram\TelegramLinkData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TelegramLinkData */
class TelegramLinkResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return ['code' => $this->code, 'expires_at' => $this->expiresAt, 'url' => $this->url, 'qr_svg' => $this->qrSvg];
    }
}
