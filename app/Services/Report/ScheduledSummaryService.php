<?php

declare(strict_types=1);

namespace App\Services\Report;

use App\DTOs\Report\CategoryRowData;
use App\Enums\TransactionType;
use App\Models\Family;
use App\Notifications\ScheduledSummaryNotification;
use App\Repositories\Contracts\FamilyRepositoryInterface;
use App\Services\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/**
 * Sends scheduled weekly and monthly financial summaries to family members.
 */
class ScheduledSummaryService
{
    public function __construct(
        private readonly FamilyRepositoryInterface $families,
        private readonly ReportService $reports,
        private readonly PeriodService $periods,
        private readonly TenantContext $tenant,
    ) {}

    /**
     * @return array{weekly: int, monthly: int}
     */
    public function sendAllFamilies(string $type = 'all', ?CarbonImmutable $today = null): array
    {
        $weekly = 0;
        $monthly = 0;

        foreach ($this->families->activeFamilies() as $family) {
            $date = ($today ?? CarbonImmutable::now($family->timezone ?: 'Asia/Jakarta'))->startOfDay();

            $result = $this->tenant->run($family, function () use ($family, $type, $date): array {
                $sentWeekly = 0;
                $sentMonthly = 0;

                if (in_array($type, ['all', 'weekly'], true) && $this->shouldSendWeekly($family, $date)) {
                    $sentWeekly = $this->sendWeekly($family, $date) ? 1 : 0;
                }

                if (in_array($type, ['all', 'monthly'], true) && $this->shouldSendMonthly($family, $date)) {
                    $sentMonthly = $this->sendMonthly($family, $date) ? 1 : 0;
                }

                return ['weekly' => $sentWeekly, 'monthly' => $sentMonthly];
            });

            $weekly += $result['weekly'];
            $monthly += $result['monthly'];
        }

        return ['weekly' => $weekly, 'monthly' => $monthly];
    }

    private function shouldSendWeekly(Family $family, CarbonImmutable $today): bool
    {
        $enabled = (bool) ($family->settings['weekly_summary_enabled'] ?? true);

        return $enabled && $today->isMonday();
    }

    private function shouldSendMonthly(Family $family, CarbonImmutable $today): bool
    {
        $enabled = (bool) ($family->settings['monthly_summary_enabled'] ?? true);
        if (! $enabled) {
            return false;
        }

        $current = $this->periods->containing($today);

        return $today->equalTo($current->start);
    }

    private function sendWeekly(Family $family, CarbonImmutable $today): bool
    {
        $from = $today->subWeek()->startOfWeek();
        $to = $today->subWeek()->endOfWeek();
        $label = $from->translatedFormat('j M').' – '.$to->translatedFormat('j M Y');

        return $this->dispatch($family, 'weekly_summary', $from, $to, $label);
    }

    private function sendMonthly(Family $family, CarbonImmutable $today): bool
    {
        $current = $this->periods->containing($today);
        $previous = $this->periods->previous($current);
        $label = $this->periods->labelMonth($previous)->translatedFormat('F Y');

        return $this->dispatch($family, 'monthly_summary', $previous->start, $previous->end, $label);
    }

    private function dispatch(
        Family $family,
        string $kind,
        CarbonImmutable $from,
        CarbonImmutable $to,
        string $periodLabel,
    ): bool {
        $lockKey = "summary:{$kind}:{$family->id}:{$from->toDateString()}";
        if (! Cache::add($lockKey, true, now()->addDays(2))) {
            return false;
        }

        $totals = $this->reports->totals($from, $to);
        $categories = $this->reports->categories($from, $to, TransactionType::Expense);

        $topCategories = array_map(
            fn (CategoryRowData $row): array => [
                'name' => $row->name,
                'amount_formatted' => $row->amount->formatted,
            ],
            array_slice(
                array_values(array_filter($categories, fn (CategoryRowData $row): bool => $row->amount->amount > 0)),
                0,
                3,
            ),
        );

        $notification = new ScheduledSummaryNotification(
            kind: $kind,
            familyId: $family->id,
            familyName: $family->name,
            periodLabel: $periodLabel,
            from: $from->toDateString(),
            to: $to->toDateString(),
            incomeFormatted: $totals['income']->formatted,
            expenseFormatted: $totals['expense']->formatted,
            netFormatted: $totals['net']->formatted,
            topCategories: $topCategories,
        );

        foreach ($this->families->members($family) as $member) {
            $member->notify($notification);
        }

        return true;
    }
}
