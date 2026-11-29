import type { RouteLocationRaw } from 'vue-router';
import type { AppNotification } from './api';

/*
 * The screen a notification opens, from its `kind` and `subject`
 * (docs/api-contracts/notifications.md). Unknown kinds open nothing: the
 * list itself is enough.
 */
export function notificationTarget(
    notification: Pick<AppNotification, 'kind' | 'subject'>,
): RouteLocationRaw | null {
    if (
        notification.kind === 'budget_threshold' &&
        notification.subject?.period
    ) {
        return {
            name: 'budgets.index',
            query: { period: notification.subject.period },
        };
    }

    return null;
}
