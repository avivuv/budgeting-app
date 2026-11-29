<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\DTOs\Report\WalletMovementData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Movements of one wallet over the range (BR-C01).
 *
 * @mixin WalletMovementData
 */
class WalletMovementResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type_label' => $this->typeLabel,
            'is_archived' => $this->isArchived,
            'opening' => new MoneyResource($this->opening),
            'income' => new MoneyResource($this->income),
            'expense' => new MoneyResource($this->expense),
            'transfer_in' => new MoneyResource($this->transferIn),
            'transfer_out' => new MoneyResource($this->transferOut),
            'closing' => new MoneyResource($this->closing),
        ];
    }
}
