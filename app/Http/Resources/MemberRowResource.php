<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\DTOs\Report\MemberRowData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One recorder in the members report; `user_id` null = "Mantan anggota".
 *
 * @mixin MemberRowData
 */
class MemberRowResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'user_id' => $this->userId,
            'name' => $this->name,
            'income' => new MoneyResource($this->income),
            'expense' => new MoneyResource($this->expense),
            'expense_share' => $this->expenseShare,
            'count' => $this->count,
        ];
    }
}
