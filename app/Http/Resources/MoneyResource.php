<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\DTOs\Report\MoneyData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An amount in integer rupiah with its display text (docs/api-contracts/reports.md).
 *
 * @mixin MoneyData
 */
class MoneyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'amount' => $this->amount,
            'formatted' => $this->formatted,
        ];
    }
}
