<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\DTOs\Report\MoneyData;
use App\DTOs\Report\YearlyReportData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Expense per category and month of one year (the yearly heatmap).
 *
 * @mixin YearlyReportData
 */
class YearlyReportResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'year' => $this->year,
            /**
             * Short month labels, 12 of them.
             *
             * @var list<string>
             */
            'months' => $this->months,
            /**
             * One row per category: 12 monthly amounts (integer rupiah) and the total.
             *
             * @var list<array{id: int, name: string, values: list<int>, total: array{amount: int, formatted: string}}>
             */
            'categories' => array_map(fn (array $category): array => [
                'id' => $category['id'],
                'name' => $category['name'],
                'values' => $category['values'],
                'total' => (new MoneyResource($category['total']))->resolve($request),
            ], $this->categories),
            /**
             * @var list<array{amount: int, formatted: string}>
             */
            'month_totals' => array_map(
                fn (MoneyData $month): array => (new MoneyResource($month))->resolve($request),
                $this->monthTotals,
            ),
            'total' => new MoneyResource($this->total),
            'income' => new MoneyResource($this->income),
            /** Short label of the month with the most expense; null without expense. */
            'peak_month' => $this->peakMonth,
        ];
    }
}
