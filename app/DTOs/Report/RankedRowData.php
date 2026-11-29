<?php

declare(strict_types=1);

namespace App\DTOs\Report;

use Spatie\LaravelData\Data;

/**
 * A named total in a ranking (merchants, tags).
 */
class RankedRowData extends Data
{
    public function __construct(
        public string $name,
        public MoneyData $amount,
        public int $count,
        public ?float $share,
    ) {}
}
