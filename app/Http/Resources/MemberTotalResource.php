<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\DTOs\Dashboard\MemberTotalData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Spending recorded by one member (INV-05, widget `members`).
 *
 * @mixin MemberTotalData
 */
class MemberTotalResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'user_id' => $this->userId,
            'name' => $this->name,
            'amount' => $this->amount,
            'formatted' => $this->formatted,
            'count' => $this->count,
            'percentage' => $this->percentage,
        ];
    }
}
