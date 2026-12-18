<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\RecurringRule;
use App\Models\User;

/**
 * BR-B09: members manage their own rules, owner/admin manage all, viewers read only.
 */
class RecurringRulePolicy extends FamilyPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isMember($user);
    }

    public function view(User $user, RecurringRule $rule): bool
    {
        return $this->isMember($user);
    }

    public function create(User $user): bool
    {
        return $this->canWrite($user);
    }

    public function update(User $user, RecurringRule $rule): bool
    {
        return $this->canManage($user)
            || ($this->canWrite($user) && $rule->created_by === $user->id);
    }

    public function delete(User $user, RecurringRule $rule): bool
    {
        return $this->update($user, $rule);
    }

    public function toggle(User $user, RecurringRule $rule): bool
    {
        return $this->update($user, $rule);
    }

    public function pay(User $user, RecurringRule $rule): bool
    {
        return $this->update($user, $rule);
    }
}
