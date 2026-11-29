<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\DTOs\Report\RankedRowData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One merchant (or note) or tag, biggest first.
 *
 * @mixin RankedRowData
 */
class RankedRowResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->name,
            'amount' => new MoneyResource($this->amount),
            'count' => $this->count,
            'share' => $this->share,
        ];
    }
}
