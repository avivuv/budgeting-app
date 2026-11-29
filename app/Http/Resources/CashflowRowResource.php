<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\DTOs\Report\CashflowRowData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One period of the cash-flow report; `closing` = total balance (INV-02).
 *
 * @mixin CashflowRowData
 */
class CashflowRowResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'key' => $this->key,
            'label' => $this->label,
            'start' => $this->start,
            'end' => $this->end,
            'income' => new MoneyResource($this->income),
            'expense' => new MoneyResource($this->expense),
            'net' => new MoneyResource($this->net),
            'opening' => new MoneyResource($this->opening),
            'closing' => new MoneyResource($this->closing),
        ];
    }
}
