<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\DTOs\Wallet\WalletItemData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A wallet with its balance at the end of a period (BR-C01, widget `wallets`).
 *
 * @mixin WalletItemData
 */
class WalletBalanceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type->value,
            'type_label' => $this->typeLabel,
            'initial_balance' => $this->initialBalance,
            'balance' => $this->balance,
            'balance_formatted' => $this->balanceFormatted,
            'color' => $this->color,
            'icon' => $this->icon,
            'is_archived' => $this->isArchived,
        ];
    }
}
