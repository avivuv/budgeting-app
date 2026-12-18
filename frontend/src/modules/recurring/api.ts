import { useMutation, useQuery } from '@tanstack/vue-query';
import { computed } from 'vue';
import { api, useInvalidate } from '@/core/api';
import { useSession } from '@/core/stores/session';

export type RecurringFrequency = 'daily' | 'weekly' | 'monthly' | 'yearly';

export type RecurringRule = {
    id: number;
    type: 'income' | 'expense';
    type_label: string;
    amount: number;
    amount_formatted: string;
    wallet_id: number;
    wallet_name: string;
    category_id: number;
    category_name: string;
    note: string | null;
    frequency: RecurringFrequency;
    frequency_label: string;
    interval: number;
    day_of_month: string;
    next_run_at: string;
    next_run_at_formatted: string;
    end_at: string | null;
    end_at_formatted: string | null;
    auto_create: boolean;
    remind_days_before: number;
    is_active: boolean;
    paused_reason: string | null;
    is_due: boolean;
    can_edit: boolean;
    created_by: number;
    creator_name: string;
};

export type RecurringRuleList = {
    data: RecurringRule[];
    meta: {
        can_create: boolean;
        frequencies: Array<{ value: RecurringFrequency; label: string }>;
    };
};

export type RecurringRuleInput = {
    type: 'income' | 'expense';
    amount: string;
    wallet_id: number | null;
    category_id: number | null;
    note: string;
    frequency: RecurringFrequency;
    interval: number;
    day_of_month: string;
    next_run_at: string;
    end_at: string;
    auto_create: boolean;
    remind_days_before: number;
};

const KEYS = ['recurring', 'transactions', 'wallets', 'dashboard', 'reports'];

export function useRecurringRules() {
    const session = useSession();

    return useQuery({
        queryKey: computed(() => ['recurring', session.currentFamilyId]),
        queryFn: () => api.get<RecurringRuleList>('/recurring'),
        enabled: computed(() => session.currentFamilyId !== null),
    });
}

export function useSaveRecurringRule() {
    const invalidate = useInvalidate();

    return useMutation({
        mutationFn: ({
            id,
            input,
        }: {
            id?: number;
            input: RecurringRuleInput;
        }) => {
            const body = {
                ...input,
                note: input.note.trim() || null,
                end_at: input.end_at || null,
                day_of_month:
                    (input.frequency === 'monthly' ||
                        input.frequency === 'yearly') &&
                    input.day_of_month !== ''
                        ? Number(input.day_of_month)
                        : null,
            };

            return id === undefined
                ? api.post<{ data: RecurringRule }>('/recurring', body)
                : api.put<{ data: RecurringRule }>(`/recurring/${id}`, body);
        },
        onSuccess: () => invalidate(['recurring']),
    });
}

export function useToggleRecurringRule() {
    const invalidate = useInvalidate();

    return useMutation({
        mutationFn: (id: number) =>
            api.patch<{ message: string; data: RecurringRule }>(
                `/recurring/${id}/toggle`,
            ),
        onSuccess: () => invalidate(['recurring']),
    });
}

export function usePayRecurringRule() {
    const invalidate = useInvalidate();

    return useMutation({
        mutationFn: (id: number) =>
            api.post<{
                message: string;
                data: { rule: RecurringRule; transaction_id: number };
            }>(`/recurring/${id}/pay`),
        onSuccess: () => invalidate(KEYS),
    });
}

export function useDeleteRecurringRule() {
    const invalidate = useInvalidate();

    return useMutation({
        mutationFn: (id: number) => api.delete(`/recurring/${id}`),
        onSuccess: () => invalidate(['recurring']),
    });
}
