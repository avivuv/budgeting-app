import { useQuery, useQueryClient } from '@tanstack/vue-query';
import { computed } from 'vue';
import { api } from '@/core/api';
import type { Envelope, Schemas } from '@/core/api';
import { useSession } from '@/core/stores/session';

export type TelegramSettings = Schemas['TelegramSettingsResource'];
export type TelegramLink = Schemas['TelegramLinkResource'];

export function useTelegram() {
    const session = useSession();
    const client = useQueryClient();
    const settings = useQuery({
        queryKey: computed(() => [
            'telegram-settings',
            session.user?.id,
            session.currentFamilyId,
        ]),
        queryFn: () => api.get<Envelope<TelegramSettings>>('/telegram'),
    });
    const refresh = () =>
        client.invalidateQueries({ queryKey: ['telegram-settings'] });
    return {
        settings,
        link: (purpose: 'private' | 'group') =>
            api.post<Envelope<TelegramLink>>('/telegram/link', { purpose }),
        async update(
            input: Partial<
                Pick<
                    TelegramSettings,
                    'notifications_enabled' | 'auto_save' | 'group_show_balance'
                >
            >,
        ) {
            const result = await api.patch<Envelope<TelegramSettings>>(
                '/telegram',
                input,
            );
            await refresh();
            return result;
        },
        async unlink() {
            await api.delete('/telegram/link');
            await refresh();
            return true;
        },
        async removeGroup(id: number) {
            await api.delete(`/telegram/groups/${id}`);
            await refresh();
            return true;
        },
    };
}
