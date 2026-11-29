<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\DTOs\Dashboard\StatData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One summary figure with the change against the previous period (BR-A05, `Stat`).
 *
 * @mixin StatData
 */
class StatResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'amount' => $this->amount,
            'formatted' => $this->formatted,
            'previous' => $this->previous,
            'change' => $this->change,
        ];
    }
}
