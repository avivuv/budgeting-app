<?php

declare(strict_types=1);

namespace App\DTOs\Admin;

use Spatie\LaravelData\Data;

class AdminFamilyData extends Data
{
    public function __construct(
        public ?int $receipt_quota_monthly = null,
        public ?bool $suspended = null,
    ) {}
}
