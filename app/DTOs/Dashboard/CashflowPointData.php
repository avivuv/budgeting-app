<?php

declare(strict_types=1);

namespace App\DTOs\Dashboard;

use Spatie\LaravelData\Data;

/**
 * Income vs expense of one period in the cash-flow chart.
 */
class CashflowPointData extends Data
{
    public function __construct(
        public string $key,
        public string $label,
        public int $income,
        public int $expense,
        public int $net,
    ) {}
}
