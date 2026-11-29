<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\User;
use App\Services\User\ApiTokenService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * One personal API token of the signed-in user (docs/api-contracts/settings.md).
 * The secret itself is never part of it (only once, on creation).
 *
 * @mixin PersonalAccessToken
 */
class ApiTokenResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'name' => (string) $this->name,
            'can_write' => in_array(ApiTokenService::WRITE, $this->abilities ?? [], true),
            /** @var string|null */
            'last_used_at' => $this->last_used_at?->toIso8601String(),
            /** @var string|null */
            'expires_at' => $this->expires_at?->toIso8601String(),
            /** The token this request is made with (never true for the SPA session). */
            'is_current' => $this->id === self::currentTokenId($request),
        ];
    }

    private static function currentTokenId(Request $request): ?int
    {
        $user = $request->user();

        // The SPA session carries no personal token (only a transient one).
        if (! $user instanceof User || $request->bearerToken() === null) {
            return null;
        }

        return (int) $user->currentAccessToken()->id;
    }
}
