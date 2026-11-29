<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\DTOs\Savings\SavingGoalItemData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A saving goal with its progress (docs/api-contracts/savings.md, widget `goals`).
 *
 * @mixin SavingGoalItemData
 */
class SavingGoalItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'icon' => $this->icon,
            'color' => $this->color,
            'target_amount' => $this->targetAmount,
            'target_formatted' => $this->targetFormatted,
            'progress' => $this->progress,
            'progress_formatted' => $this->progressFormatted,
            'remaining' => $this->remaining,
            'remaining_formatted' => $this->remainingFormatted,
            'percentage' => $this->percentage,
            'achieved' => $this->achieved,
            'wallet_id' => $this->walletId,
            'wallet_name' => $this->walletName,
            'deadline' => $this->deadline,
            'deadline_formatted' => $this->deadlineFormatted,
            'monthly_needed' => $this->monthlyNeeded,
            'monthly_needed_formatted' => $this->monthlyNeededFormatted,
        ];
    }
}
