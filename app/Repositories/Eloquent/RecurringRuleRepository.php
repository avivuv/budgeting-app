<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\RecurringRule;
use App\Models\Transaction;
use App\Repositories\Contracts\RecurringRuleRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepository<RecurringRule>
 */
class RecurringRuleRepository extends BaseRepository implements RecurringRuleRepositoryInterface
{
    public function __construct(RecurringRule $model)
    {
        parent::__construct($model);
    }

    public function listForFamily(): Collection
    {
        return $this->query()
            ->with(['wallet:id,name,is_archived', 'category:id,name,is_archived', 'creator:id,name'])
            ->orderByDesc('is_active')
            ->orderBy('next_run_at')
            ->orderByDesc('id')
            ->get();
    }

    public function dueOrRemindableForFamily(CarbonImmutable $today): Collection
    {
        return $this->query()
            ->with(['wallet', 'category', 'creator'])
            ->where('is_active', true)
            ->where(function ($q) use ($today): void {
                $q->where('next_run_at', '<=', $today->toDateString())
                    ->orWhereRaw('DATE_SUB(next_run_at, INTERVAL remind_days_before DAY) <= ?', [$today->toDateString()]);
            })
            ->orderBy('id')
            ->get();
    }

    public function hasTransactionForDate(RecurringRule $rule, CarbonImmutable $dueDate): bool
    {
        return Transaction::query()
            ->where('recurring_rule_id', $rule->id)
            ->whereDate('date', $dueDate->toDateString())
            ->exists();
    }
}
