<?php

declare(strict_types=1);

use App\Enums\RecurringFrequency;
use App\Support\Recurring\RecurringScheduleCalculator;
use Carbon\CarbonImmutable;

it('advances daily and weekly schedules by interval', function () {
    $calc = new RecurringScheduleCalculator;

    expect($calc->nextRunDate(CarbonImmutable::parse('2026-10-31'), RecurringFrequency::Daily, 3)->toDateString())
        ->toBe('2026-11-03')
        ->and($calc->nextRunDate(CarbonImmutable::parse('2026-10-31'), RecurringFrequency::Weekly, 2)->toDateString())
        ->toBe('2026-11-14');
});

it('clamps day_of_month to the last day of shorter months and restores it in longer months [BR-G01]', function () {
    $calc = new RecurringScheduleCalculator;

    // 2026 is not a leap year: Jan 31 -> Feb 28 -> Mar 31.
    $feb = $calc->nextRunDate(CarbonImmutable::parse('2026-01-31'), RecurringFrequency::Monthly, 1, 31);
    $mar = $calc->nextRunDate($feb, RecurringFrequency::Monthly, 1, 31);

    expect($feb->toDateString())->toBe('2026-02-28')
        ->and($mar->toDateString())->toBe('2026-03-31');

    // 2028 is a leap year: Jan 31 -> Feb 29.
    $leapFeb = $calc->nextRunDate(CarbonImmutable::parse('2028-01-31'), RecurringFrequency::Monthly, 1, 31);
    expect($leapFeb->toDateString())->toBe('2028-02-29');
});

it('clamps yearly leap-day schedules to Feb 28 in non-leap years [BR-G01]', function () {
    $calc = new RecurringScheduleCalculator;

    $next = $calc->nextRunDate(CarbonImmutable::parse('2024-02-29'), RecurringFrequency::Yearly, 1, 29);

    expect($next->toDateString())->toBe('2025-02-28');
});

it('stops rules once next_run_at passes end_at [BR-G04]', function () {
    $calc = new RecurringScheduleCalculator;
    $end = CarbonImmutable::parse('2026-12-31');

    expect($calc->shouldDeactivate($end, CarbonImmutable::parse('2026-12-31')))->toBeFalse()
        ->and($calc->shouldDeactivate($end, CarbonImmutable::parse('2027-01-01')))->toBeTrue()
        ->and($calc->shouldDeactivate(null, CarbonImmutable::parse('2030-01-01')))->toBeFalse();
});
