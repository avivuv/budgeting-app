<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\DTOs\Dashboard\PeriodData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A monthly family period (BR-D01/D02, docs/api-contracts/reports.md `Period`).
 *
 * @mixin PeriodData
 */
class PeriodResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'key' => $this->key,
            'label' => $this->label,
            'range' => $this->range,
            'start' => $this->start,
            'end' => $this->end,
            'previous_key' => $this->previousKey,
            'next_key' => $this->nextKey,
            'is_current' => $this->isCurrent,
        ];
    }
}
