<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Wallet;
use App\Support\Money\MoneyFormatter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Wallet
 */
class WalletResource extends JsonResource
{
    /**
     * @param  array<int, int>  $balances  wallet id => balance, computed by WalletService
     */
    public function __construct(Wallet $wallet, private readonly array $balances = [])
    {
        parent::__construct($wallet);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var int|null $balance */
        $balance = isset($this->balances[$this->id]) ? (int) $this->balances[$this->id] : null;
        $formatted = $balance === null ? null : MoneyFormatter::format($balance);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'initial_balance' => $this->initial_balance,
            'balance' => $balance,
            'balance_formatted' => $formatted,
            'color' => $this->color,
            'icon' => $this->icon,
            'is_archived' => $this->is_archived,
        ];
    }
}
