import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query';
import { api } from '@/core/api';
import type { Schemas } from '@/core/api';
import { useSession } from '@/core/stores/session';

/*
 * The signed-in user's notifications, across all their families
 * (docs/api-contracts/notifications.md). They belong to the user, not the
 * active family, so the query key holds no family id.
 */
export type AppNotification = Schemas['NotificationResource'];

export type NotificationList = {
    data: AppNotification[];
    meta: { unread_count: number };
};

const KEY = ['notifications'];

export function useNotifications() {
    return useQuery({
        queryKey: KEY,
        queryFn: () => api.get<NotificationList>('/notifications'),
    });
}

/** Mark one notification (by id) or all of them (no id) as read. */
export function useMarkRead() {
    const client = useQueryClient();
    const session = useSession();

    return useMutation({
        mutationFn: (id?: string) =>
            api.post<{ meta: { unread_count: number } }>(
                '/notifications/read',
                id === undefined ? {} : { id },
            ),
        // The bell's count comes from GET /me.
        onSuccess: () =>
            Promise.all([
                client.invalidateQueries({ queryKey: KEY }),
                session.load(),
            ]),
    });
}
