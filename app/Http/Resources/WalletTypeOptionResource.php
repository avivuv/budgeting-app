<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\WalletType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One choice of the wallet type select, with its Indonesian label, so clients
 * (web SPA, later Android) do not repeat the enum labels
 * (docs/api-contracts/wallets.md `meta.wallet_types`).
 *
 * @mixin WalletType
 */
class WalletTypeOptionResource extends JsonResource
{
    /**
     * @return array<string, string>
     */
    public function toArray(Request $request): array
    {
        /** @var WalletType $type */
        $type = $this->resource;

        return [
            'value' => $type->value,
            'label' => $type->label(),
        ];
    }
}
