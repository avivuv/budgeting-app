<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Laravel\Passkeys\Passkey;

/**
 * One passkey of the signed-in user (docs/api-contracts/settings.md).
 *
 * @mixin Passkey
 */
class PasskeyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'name' => (string) $this->name,
            /**
             * Password manager or device that holds it, when known.
             *
             * @var string|null
             */
            'authenticator' => $this->authenticator,
            /** @var string|null */
            'created_at' => $this->created_at?->toIso8601String(),
            /** @var string|null */
            'last_used_at' => $this->last_used_at?->toIso8601String(),
        ];
    }
}
