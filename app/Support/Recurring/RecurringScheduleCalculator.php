<?php

declare(strict_types=1);

namespace App\Support\Recurring;

use App\Enums\RecurringFrequency;
use Carbon\CarbonImmutable;

/**
 * Pure date calculations for recurring schedules (BR-G01, BR-G04).
 */
final class RecurringScheduleCalculator
{
    public function nextRunDate(
        CarbonImmutable $currentDueDate,
        RecurringFrequency $frequency,
        int $interval = 1,
        ?int $dayOfMonth = null,
    ): CarbonImmutable {
        $step = max(1, $interval);

        return match ($frequency) {
            RecurringFrequency::Daily => $currentDueDate->addDays($step),
            RecurringFrequency::Weekly => $currentDueDate->addWeeks($step),
            RecurringFrequency::Monthly => $this->addMonthsClamped(
                $currentDueDate,
                $step,
                $dayOfMonth ?? $currentDueDate->day,
            ),
            RecurringFrequency::Yearly => $this->addYearsClamped(
                $currentDueDate,
                $step,
                $dayOfMonth ?? $currentDueDate->day,
            ),
        };
    }

    public function shouldDeactivate(?CarbonImmutable $endAt, CarbonImmutable $nextRunAt): bool
    {
        return $endAt !== null && $nextRunAt->greaterThan($endAt);
    }

    private function addMonthsClamped(CarbonImmutable $date, int $months, int $targetDay): CarbonImmutable
    {
        $targetMonth = $date->startOfMonth()->addMonths($months);
        $day = min(max(1, $targetDay), $targetMonth->daysInMonth);

        return $targetMonth->setDay($day);
    }

    private function addYearsClamped(CarbonImmutable $date, int $years, int $targetDay): CarbonImmutable
    {
        $targetMonth = $date->startOfMonth()->addYears($years);
        $day = min(max(1, $targetDay), $targetMonth->daysInMonth);

        return $targetMonth->setDay($day);
    }
}
