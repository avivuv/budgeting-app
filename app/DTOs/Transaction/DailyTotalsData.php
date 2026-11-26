<?php

declare(strict_types=1);

namespace App\DTOs\Transaction;

use App\Support\Money\MoneyFormatter;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Income and expense subtotal of one day in the list (INV-06), with the money
 * already formatted so the SPA and Android never sum or format themselves.
 */
#[MapOutputName(SnakeCaseMapper::class)]
class DailyTotalsData extends Data
{
    public function __construct(
        public int $income,
        public int $expense,
        public string $incomeFormatted,
        public string $expenseFormatted,
    ) {}

    /**
     * @param  array{income: int, expense: int}  $totals
     */
    public static function fromTotals(array $totals): self
    {
        $income = (int) $totals['income'];
        $expense = (int) $totals['expense'];

        return new self(
            income: $income,
            expense: $expense,
            incomeFormatted: MoneyFormatter::format($income),
            expenseFormatted: MoneyFormatter::format($expense),
        );
    }
}
