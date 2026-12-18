<?php

declare(strict_types=1);

namespace App\Services\Recurring;

use App\Models\Family;
use App\Models\RecurringRule;
use App\Notifications\RecurringPausedNotification;
use App\Notifications\RecurringReminderNotification;
use App\Repositories\Contracts\FamilyRepositoryInterface;
use App\Repositories\Contracts\RecurringRuleRepositoryInterface;
use App\Services\Tenancy\TenantContext;
use App\Support\Money\MoneyFormatter;
use App\Support\Recurring\RecurringScheduleCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Daily scheduler logic for recurring rules (BR-G01..G04).
 */
class RecurringSchedulerService
{
    public function __construct(
        private readonly FamilyRepositoryInterface $families,
        private readonly RecurringRuleRepositoryInterface $rules,
        private readonly RecurringRuleService $ruleService,
        private readonly RecurringScheduleCalculator $calculator,
        private readonly TenantContext $tenant,
    ) {}

    /**
     * Process all due/remindable rules across active families.
     *
     * @return array{created: int, reminded: int, paused: int, ended: int}
     */
    public function processAllFamilies(?CarbonImmutable $today = null): array
    {
        $summary = ['created' => 0, 'reminded' => 0, 'paused' => 0, 'ended' => 0];

        foreach ($this->families->activeFamilies() as $family) {
            $date = $today ?? CarbonImmutable::now($family->timezone ?: 'Asia/Jakarta')->startOfDay();
            $result = $this->tenant->run($family, fn (): array => $this->processFamily($family, $date));

            $summary['created'] += $result['created'];
            $summary['reminded'] += $result['reminded'];
            $summary['paused'] += $result['paused'];
            $summary['ended'] += $result['ended'];
        }

        return $summary;
    }

    /**
     * @return array{created: int, reminded: int, paused: int, ended: int}
     */
    public function processFamily(Family $family, CarbonImmutable $today): array
    {
        $created = 0;
        $reminded = 0;
        $paused = 0;
        $ended = 0;

        foreach ($this->rules->dueOrRemindableForFamily($today) as $rule) {
            match ($this->processRule($family, $rule, $today)) {
                'created' => $created++,
                'reminded' => $reminded++,
                'paused' => $paused++,
                'ended' => $ended++,
                default => null,
            };
        }

        return [
            'created' => $created,
            'reminded' => $reminded,
            'paused' => $paused,
            'ended' => $ended,
        ];
    }

    private function processRule(Family $family, RecurringRule $rule, CarbonImmutable $today): ?string
    {
        // BR-G04: stop once next_run_at passes end_at.
        if ($this->calculator->shouldDeactivate($rule->end_at, $rule->next_run_at)) {
            $this->rules->update($rule, ['is_active' => false]);

            return 'ended';
        }

        // BR-G04: pause and notify creator if wallet or category is archived.
        $pauseReason = $this->archivedReason($rule);
        if ($pauseReason !== null) {
            $this->rules->update($rule, [
                'is_active' => false,
                'paused_reason' => $pauseReason,
            ]);

            $rule->creator->notify(new RecurringPausedNotification(
                familyId: $family->id,
                familyName: $family->name,
                ruleId: $rule->id,
                titleText: $rule->note ?: $rule->category->name,
                reasonText: $pauseReason,
            ));

            return 'paused';
        }

        $dueDate = $rule->next_run_at;
        $isDue = $dueDate->lessThanOrEqualTo($today);

        if ($isDue && $rule->auto_create) {
            return $this->createDueTransaction($rule, $dueDate);
        }

        // Reminder window: either auto_create=false and due, or within remind_days_before.
        $remindAt = $dueDate->subDays($rule->remind_days_before);
        if ($today->greaterThanOrEqualTo($remindAt) && ! $rule->last_reminded_for_date?->equalTo($dueDate)) {
            $this->rules->update($rule, [
                'last_reminded_for_date' => $dueDate->toDateString(),
            ]);

            $rule->creator->notify(new RecurringReminderNotification(
                familyId: $family->id,
                familyName: $family->name,
                ruleId: $rule->id,
                titleText: $rule->note ?: $rule->category->name,
                amountFormatted: MoneyFormatter::format($rule->amount),
                dueDate: $dueDate->toDateString(),
                dueDateFormatted: $dueDate->translatedFormat('d M Y'),
                autoCreate: $rule->auto_create,
            ));

            return 'reminded';
        }

        return null;
    }

    private function createDueTransaction(RecurringRule $rule, CarbonImmutable $dueDate): ?string
    {
        return Cache::lock("recurring:run:{$rule->id}:{$dueDate->toDateString()}", 10)->block(5, function () use ($rule, $dueDate): ?string {
            return DB::transaction(function () use ($rule, $dueDate): ?string {
                $fresh = $this->rules->findOrFail($rule->id);

                if (! $fresh->is_active || $this->rules->hasTransactionForDate($fresh, $dueDate)) {
                    return null;
                }

                $this->ruleService->recordOccurrence($fresh, $dueDate, $fresh->creator);

                return 'created';
            });
        });
    }

    private function archivedReason(RecurringRule $rule): ?string
    {
        if ($rule->wallet->is_archived) {
            return "Dompet \"{$rule->wallet->name}\" sudah diarsipkan.";
        }

        if ($rule->category->is_archived) {
            return "Kategori \"{$rule->category->name}\" sudah diarsipkan.";
        }

        return null;
    }
}
