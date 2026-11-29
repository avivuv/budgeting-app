<?php

declare(strict_types=1);

namespace App\Services\User;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Notifications\DatabaseNotification;

/**
 * The web notification bell (docs/07 §4b): budget alerts and, later, receipts,
 * invitations and exports.
 */
class NotificationService
{
    public const int LIST_LIMIT = 50;

    public function __construct(
        private readonly UserRepositoryInterface $users,
    ) {}

    public function unreadCount(User $user): int
    {
        return $this->users->unreadNotificationCount($user);
    }

    /**
     * Newest notifications across the user's families
     * (docs/api-contracts/notifications.md); shaped by NotificationResource.
     *
     * @return Collection<int, DatabaseNotification>
     */
    public function feed(User $user): Collection
    {
        return $this->users->notifications($user, self::LIST_LIMIT);
    }

    /**
     * Mark one notification (or all) as read. An id of someone else's
     * notification is "not found".
     */
    public function markRead(User $user, ?string $id = null): void
    {
        if ($id !== null && ! $this->users->ownsNotification($user, $id)) {
            throw (new ModelNotFoundException)->setModel(DatabaseNotification::class, [$id]);
        }

        $this->users->markNotificationsRead($user, $id);
    }
}
