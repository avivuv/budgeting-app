<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\DTOs\Dashboard\DashboardSummaryData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Balance, income, expense and net of a period (GET /summary).
 *
 * @mixin DashboardSummaryData
 */
class DashboardSummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'balance' => new StatResource($this->balance),
            'income' => new StatResource($this->income),
            'expense' => new StatResource($this->expense),
            'net' => new StatResource($this->net),
        ];
    }
}
