<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Enums\FamilyRole;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Family;
use App\Models\Receipt;
use App\Models\ReceiptItem;
use App\Models\RecurringRule;
use App\Models\SavingGoal;
use App\Models\Tag;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Repositories\Contracts\FamilyRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepository<Family>
 */
class FamilyRepository extends BaseRepository implements FamilyRepositoryInterface
{
    public function __construct(Family $model)
    {
        parent::__construct($model);
    }

    public function addMember(Family $family, User $user, FamilyRole $role): void
    {
        $family->members()->attach($user->id, [
            'role' => $role->value,
            'joined_at' => now(),
        ]);
    }

    public function members(Family $family): Collection
    {
        return $family->members()
            ->orderByRaw("FIELD(family_user.role, 'owner', 'admin', 'member', 'viewer')")
            ->orderBy('users.name')
            ->get();
    }

    public function findMember(Family $family, int $userId): ?User
    {
        return $family->members()->whereKey($userId)->first();
    }

    public function updateRole(Family $family, User $user, FamilyRole $role): void
    {
        $family->members()->updateExistingPivot($user->id, ['role' => $role->value]);
    }

    public function removeMember(Family $family, User $user): void
    {
        $family->members()->detach($user->id);

        if ($user->current_family_id === $family->id) {
            $this->setCurrentFamily($user, null);
        }
    }

    public function isMember(Family $family, string $email): bool
    {
        return $family->members()->where('users.email', mb_strtolower($email))->exists();
    }

    public function forUser(User $user): Collection
    {
        return $user->families()->orderBy('families.name')->get();
    }

    public function findForMember(int $familyId, User $user): ?Family
    {
        return $user->families()->whereKey($familyId)->first();
    }

    public function roleOf(Family $family, User $user): ?FamilyRole
    {
        return $this->findForMember($family->id, $user)?->membership?->role;
    }

    public function setCurrentFamily(User $user, ?Family $family): void
    {
        $user->forceFill(['current_family_id' => $family?->id])->save();
    }

    public function slugExists(string $slug): bool
    {
        return $this->query()->withTrashed()->where('slug', $slug)->exists();
    }

    public function activeFamilies(): Collection
    {
        return $this->query()->whereNull('suspended_at')->orderBy('id')->get();
    }

    public function cleanupFamilies(): Collection
    {
        return $this->query()->withTrashed()->orderBy('id')->get();
    }

    public function softDelete(Family $family): void
    {
        $members = $family->members()->get();

        foreach ($members as $member) {
            if ($member->current_family_id === $family->id) {
                $next = $member->families()
                    ->where('families.id', '!=', $family->id)
                    ->orderBy('families.name')
                    ->first();

                $this->setCurrentFamily($member, $next);
            }
        }

        $family->delete();
    }

    /**
     * @return array<string, mixed>
     */
    public function exportSnapshot(Family $family): array
    {
        $members = $this->members($family)->map(fn (User $user): array => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->membership?->role?->value,
            'joined_at' => $user->membership?->joined_at?->toIso8601String(),
        ])->values()->all();

        $wallets = Wallet::query()->orderBy('sort_order')->orderBy('id')->get()
            ->map(fn (Wallet $w): array => [
                'id' => $w->id,
                'name' => $w->name,
                'type' => $w->type->value,
                'initial_balance' => $w->initial_balance,
                'is_archived' => $w->is_archived,
                'sort_order' => $w->sort_order,
                'created_at' => $w->created_at?->toIso8601String(),
            ])->values()->all();

        $categories = Category::query()->orderBy('sort_order')->orderBy('id')->get()
            ->map(fn (Category $c): array => [
                'id' => $c->id,
                'parent_id' => $c->parent_id,
                'type' => $c->type->value,
                'name' => $c->name,
                'icon' => $c->icon,
                'color' => $c->color,
                'keywords' => $c->keywords,
                'is_default' => $c->is_default,
                'is_archived' => $c->is_archived,
                'sort_order' => $c->sort_order,
            ])->values()->all();

        $tags = Tag::query()->orderBy('name')->get()
            ->map(fn (Tag $t): array => [
                'id' => $t->id,
                'name' => $t->name,
            ])->values()->all();

        $budgets = Budget::query()->orderBy('period')->orderBy('id')->get()
            ->map(fn (Budget $b): array => [
                'id' => $b->id,
                'category_id' => $b->category_id,
                'period' => $b->period,
                'amount' => $b->amount,
                'created_at' => $b->created_at?->toIso8601String(),
            ])->values()->all();

        $savingGoals = SavingGoal::query()->orderBy('id')->get()
            ->map(fn (SavingGoal $g): array => [
                'id' => $g->id,
                'name' => $g->name,
                'target_amount' => $g->target_amount,
                'saved_amount' => $g->saved_amount,
                'wallet_id' => $g->wallet_id,
                'deadline' => $g->deadline?->toDateString(),
                'achieved_at' => $g->achieved_at?->toIso8601String(),
                'created_at' => $g->created_at?->toIso8601String(),
            ])->values()->all();

        $recurringRules = RecurringRule::query()->orderBy('id')->get()
            ->map(fn (RecurringRule $r): array => [
                'id' => $r->id,
                'wallet_id' => $r->wallet_id,
                'category_id' => $r->category_id,
                'type' => $r->type->value,
                'amount' => $r->amount,
                'frequency' => $r->frequency->value,
                'interval' => $r->interval,
                'day_of_month' => $r->day_of_month,
                'next_run_at' => $r->next_run_at->toDateString(),
                'end_at' => $r->end_at?->toDateString(),
                'auto_create' => $r->auto_create,
                'remind_days_before' => $r->remind_days_before,
                'is_active' => $r->is_active,
                'paused_reason' => $r->paused_reason,
                'note' => $r->note,
            ])->values()->all();

        $transactions = Transaction::query()->with('tags')->orderBy('date')->orderBy('id')->get()
            ->map(fn (Transaction $t): array => [
                'id' => $t->id,
                'wallet_id' => $t->wallet_id,
                'to_wallet_id' => $t->to_wallet_id,
                'category_id' => $t->category_id,
                'created_by' => $t->created_by,
                'type' => $t->type->value,
                'amount' => $t->amount,
                'date' => $t->date->toDateString(),
                'note' => $t->note,
                'merchant' => $t->merchant,
                'source' => $t->source->value,
                'receipt_id' => $t->receipt_id,
                'recurring_rule_id' => $t->recurring_rule_id,
                'tags' => $t->tags->pluck('name')->values()->all(),
                'created_at' => $t->created_at?->toIso8601String(),
            ])->values()->all();

        $receipts = Receipt::query()->with('items')->orderBy('id')->get()
            ->map(fn (Receipt $r): array => [
                'id' => $r->id,
                'user_id' => $r->user_id,
                'status' => $r->status->value,
                'document_type' => $r->document_type?->value,
                'file_path' => $r->file_path,
                'merchant' => $r->merchant,
                'receipt_date' => $r->receipt_date?->toDateString(),
                'total' => $r->total,
                'discount' => $r->discount,
                'tax' => $r->tax,
                'payment_method' => $r->payment_method,
                'confirmed_at' => $r->confirmed_at?->toIso8601String(),
                'created_at' => $r->created_at?->toIso8601String(),
                'items' => $r->items->map(fn (ReceiptItem $i): array => [
                    'name' => $i->name,
                    'qty' => $i->qty,
                    'unit_price' => $i->unit_price,
                    'total' => $i->total,
                    'category_id' => $i->category_id,
                ])->values()->all(),
            ])->values()->all();

        return [
            'family' => [
                'id' => $family->id,
                'name' => $family->name,
                'slug' => $family->slug,
                'currency' => $family->currency,
                'timezone' => $family->timezone,
                'period_start_day' => $family->period_start_day,
                'exported_at' => now()->toIso8601String(),
            ],
            'members' => $members,
            'wallets' => $wallets,
            'categories' => $categories,
            'tags' => $tags,
            'budgets' => $budgets,
            'saving_goals' => $savingGoals,
            'recurring_rules' => $recurringRules,
            'transactions' => $transactions,
            'receipts' => $receipts,
        ];
    }
}
