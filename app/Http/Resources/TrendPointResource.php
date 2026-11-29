<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\DTOs\Dashboard\TrendPointData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Cumulative spending of one day against last period's pace (widget `trend`).
 *
 * @mixin TrendPointData
 */
class TrendPointResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'date' => $this->date,
            'label' => $this->label,
            'cumulative' => $this->cumulative,
            'pace' => $this->pace,
        ];
    }
}
