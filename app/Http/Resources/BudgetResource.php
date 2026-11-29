<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\DTOs\Budget\BudgetItemData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A budget with its realisation (docs/api-contracts/budgets.md).
 *
 * @mixin BudgetItemData
 */
class BudgetResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'period' => $this->period,
            'category' => [
                'id' => $this->categoryId,
                'name' => $this->categoryName,
                'icon' => $this->categoryIcon,
                'color' => $this->categoryColor,
                'is_sub_category' => $this->isSubCategory,
                'is_archived' => $this->isCategoryArchived,
            ],
            'amount' => $this->amount,
            'amount_formatted' => $this->amountFormatted,
            'spent' => $this->spent,
            'spent_formatted' => $this->spentFormatted,
            'remaining' => $this->remaining,
            'remaining_formatted' => $this->remainingFormatted,
            'percentage' => $this->percentage,
            'status' => $this->status->value,
            'status_label' => $this->statusLabel,
            'daily_allowance' => $this->dailyAllowance,
            'daily_allowance_formatted' => $this->dailyAllowanceFormatted,
        ];
    }
}
