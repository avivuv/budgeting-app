<?php

declare(strict_types=1);

namespace App\DTOs\Recurring;

use App\Enums\RecurringFrequency;
use App\Enums\TransactionType;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapInputName(SnakeCaseMapper::class)]
class RecurringRuleData extends Data
{
    public function __construct(
        public TransactionType $type,
        public int $amount,
        public int $walletId,
        public int $categoryId,
        public RecurringFrequency $frequency,
        #[WithCast(DateTimeInterfaceCast::class, format: 'Y-m-d')]
        public CarbonImmutable $nextRunAt,
        public int $interval = 1,
        public ?int $dayOfMonth = null,
        #[WithCast(DateTimeInterfaceCast::class, format: 'Y-m-d')]
        public ?CarbonImmutable $endAt = null,
        public ?string $note = null,
        public bool $autoCreate = true,
        public int $remindDaysBefore = 0,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toModelArray(): array
    {
        $note = $this->note !== null ? trim($this->note) : null;
        $dayOfMonth = match ($this->frequency) {
            RecurringFrequency::Monthly, RecurringFrequency::Yearly => $this->dayOfMonth ?? $this->nextRunAt->day,
            default => null,
        };

        return [
            'type' => $this->type,
            'amount' => $this->amount,
            'wallet_id' => $this->walletId,
            'category_id' => $this->categoryId,
            'note' => $note === '' ? null : $note,
            'frequency' => $this->frequency,
            'interval' => max(1, $this->interval),
            'day_of_month' => $dayOfMonth,
            'next_run_at' => $this->nextRunAt->toDateString(),
            'end_at' => $this->endAt?->toDateString(),
            'auto_create' => $this->autoCreate,
            'remind_days_before' => $this->remindDaysBefore,
        ];
    }
}
