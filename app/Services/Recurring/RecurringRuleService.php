<?php

declare(strict_types=1);

namespace App\Services\Recurring;

use App\DTOs\Recurring\RecurringRuleData;
use App\DTOs\Transaction\TransactionData;
use App\Enums\TransactionSource;
use App\Enums\TransactionType;
use App\Exceptions\Recurring\RecurringRuleException;
use App\Models\RecurringRule;
use App\Models\Transaction;
use App\Models\User;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use App\Repositories\Contracts\RecurringRuleRepositoryInterface;
use App\Repositories\Contracts\WalletRepositoryInterface;
use App\Services\Transaction\TransactionService;
use App\Support\Recurring\RecurringScheduleCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Manages recurring transaction rules & bill payment confirmations (docs/11 §G).
 */
class RecurringRuleService
{
    public function __construct(
        private readonly RecurringRuleRepositoryInterface $rules,
        private readonly WalletRepositoryInterface $wallets,
        private readonly CategoryRepositoryInterface $categories,
        private readonly TransactionService $transactions,
        private readonly RecurringScheduleCalculator $calculator,
    ) {}

    /**
     * @return Collection<int, RecurringRule>
     */
    public function list(): Collection
    {
        return $this->rules->listForFamily();
    }

    public function create(RecurringRuleData $data, User $actor): RecurringRule
    {
        $this->assertValid($data);

        $rule = $this->rules->create([
            ...$data->toModelArray(),
            'is_active' => true,
            'paused_reason' => null,
            'created_by' => $actor->id,
        ]);

        return $rule->load(['wallet:id,name,is_archived', 'category:id,name,is_archived', 'creator:id,name']);
    }

    public function update(RecurringRule $rule, RecurringRuleData $data): RecurringRule
    {
        $this->assertValid($data);

        $rule = $this->rules->update($rule, [
            ...$data->toModelArray(),
            'paused_reason' => null,
        ]);

        return $rule->load(['wallet:id,name,is_archived', 'category:id,name,is_archived', 'creator:id,name']);
    }

    public function toggle(RecurringRule $rule, ?bool $active = null): RecurringRule
    {
        $target = $active ?? ! $rule->is_active;

        if ($target) {
            $wallet = $this->wallets->findOrFail($rule->wallet_id);
            $category = $this->categories->findOrFail($rule->category_id);

            if ($wallet->is_archived || $category->is_archived) {
                throw RecurringRuleException::cannotResumeArchived();
            }
        }

        $rule = $this->rules->update($rule, [
            'is_active' => $target,
            'paused_reason' => null,
        ]);

        return $rule->load(['wallet:id,name,is_archived', 'category:id,name,is_archived', 'creator:id,name']);
    }

    /**
     * Confirm payment ("Sudah dibayar") for the current due date (BR-G03, BR-B13, BR-G02).
     */
    public function markPaid(RecurringRule $rule, User $actor): Transaction
    {
        if (! $rule->is_active) {
            throw RecurringRuleException::pausedRuleCannotBePaid();
        }

        $wallet = $this->wallets->findOrFail($rule->wallet_id);
        $category = $this->categories->findOrFail($rule->category_id);

        if ($wallet->is_archived || $category->is_archived) {
            throw RecurringRuleException::cannotResumeArchived();
        }

        $dueDate = $rule->next_run_at;

        return Cache::lock("recurring:pay:{$rule->id}:{$dueDate->toDateString()}", 10)->block(5, function () use ($rule, $actor, $dueDate): Transaction {
            return DB::transaction(function () use ($rule, $actor, $dueDate): Transaction {
                $fresh = $this->rules->findOrFail($rule->id);

                if (! $fresh->is_active) {
                    throw RecurringRuleException::pausedRuleCannotBePaid();
                }

                if ($this->rules->hasTransactionForDate($fresh, $dueDate)) {
                    throw RecurringRuleException::alreadyProcessed();
                }

                $transaction = $this->recordOccurrence($fresh, $dueDate, $actor);

                return $transaction;
            });
        });
    }

    /**
     * Create the transaction for a due date and advance the rule's next_run_at.
     */
    public function recordOccurrence(RecurringRule $rule, CarbonImmutable $dueDate, User $actor): Transaction
    {
        $transaction = $this->transactions->create(
            new TransactionData(
                type: $rule->type,
                amount: $rule->amount,
                date: $dueDate,
                walletId: $rule->wallet_id,
                categoryId: $rule->category_id,
                note: $rule->note,
                source: TransactionSource::Recurring,
                recurringRuleId: $rule->id,
            ),
            $actor,
        );

        $nextRun = $this->calculator->nextRunDate(
            $dueDate,
            $rule->frequency,
            $rule->interval,
            $rule->day_of_month,
        );

        $shouldDeactivate = $this->calculator->shouldDeactivate($rule->end_at, $nextRun);

        $this->rules->update($rule, [
            'last_run_at' => $dueDate->toDateString(),
            'next_run_at' => $nextRun->toDateString(),
            'is_active' => $shouldDeactivate ? false : $rule->is_active,
        ]);

        return $transaction;
    }

    public function delete(RecurringRule $rule): void
    {
        $this->rules->delete($rule);
    }

    private function assertValid(RecurringRuleData $data): void
    {
        if ($data->type === TransactionType::Transfer) {
            throw RecurringRuleException::invalidType();
        }

        $wallet = $this->wallets->findOrFail($data->walletId);
        if ($wallet->is_archived) {
            throw RecurringRuleException::archivedWallet();
        }

        $category = $this->categories->findOrFail($data->categoryId);
        if ($category->is_archived) {
            throw RecurringRuleException::archivedCategory();
        }

        if ($category->type !== $data->type->categoryType()) {
            throw RecurringRuleException::categoryTypeMismatch();
        }
    }
}
