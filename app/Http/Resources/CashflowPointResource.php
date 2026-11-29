<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\DTOs\Dashboard\CashflowPointData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Income, expense and net of one period (dashboard widget `cashflow`).
 *
 * @mixin CashflowPointData
 */
class CashflowPointResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'key' => $this->key,
            'label' => $this->label,
            'income' => $this->income,
            'expense' => $this->expense,
            'net' => $this->net,
        ];
    }
}
