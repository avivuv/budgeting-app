<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\BudgetStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Totals over a period's budgets (BudgetService::totals): `meta.totals` of
 * GET /budgets and `budget_totals` of the budget report.
 *
 * @property array{amount: int, spent: int, remaining: int, percentage: float|null, status: string, statusLabel: string, amountFormatted: string, spentFormatted: string, remainingFormatted: string, dailyAllowance: int, dailyAllowanceFormatted: string} $resource
 */
class BudgetTotalsResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $totals = $this->resource;

        return [
            /** @var int */
            'amount' => $totals['amount'],
            /** @var string */
            'amount_formatted' => $totals['amountFormatted'],
            /** @var int */
            'spent' => $totals['spent'],
            /** @var string */
            'spent_formatted' => $totals['spentFormatted'],
            /** @var int */
            'remaining' => $totals['remaining'],
            /** @var string */
            'remaining_formatted' => $totals['remainingFormatted'],
            /** @var float|null */
            'percentage' => $totals['percentage'],
            /** @var BudgetStatus */
            'status' => BudgetStatus::from($totals['status']),
            /** @var string */
            'status_label' => $totals['statusLabel'],
            /** @var int */
            'daily_allowance' => $totals['dailyAllowance'],
            /** @var string */
            'daily_allowance_formatted' => $totals['dailyAllowanceFormatted'],
        ];
    }
}
