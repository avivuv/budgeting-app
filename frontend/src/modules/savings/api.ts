import { useMutation, useQuery } from '@tanstack/vue-query';
import { computed } from 'vue';
import { api, useInvalidate } from '@/core/api';
import { useSession } from '@/core/stores/session';

/*
 * Savings goals (docs/api-contracts/savings.md). The payload is converted
 * to snake_case by hand, so the generated schema cannot type it yet; shapes
 * from the contract.
 */
export type SavingGoal = {
    id: number;
    name: string;
    icon: string | null;
    color: string | null;
    target_amount: number;
    target_formatted: string;
    progress: number;
    progress_formatted: string;
    remaining: number;
    remaining_formatted: string;
    percentage: number | null;
    achieved: boolean;
    wallet_id: number | null;
    wallet_name: string | null;
    deadline: string | null;
    deadline_formatted: string | null;
    monthly_needed: number | null;
    monthly_needed_formatted: string | null;
};

export type SavingGoalList = {
    data: SavingGoal[];
    meta: { can_manage: boolean; can_contribute: boolean };
};

export type SavingGoalInput = {
    name: string;
    /** Typed by the user ("15jt"); parsed by the backend (BR-A03). */
    target_amount: string;
    wallet_id: number | null;
    deadline: string;
};

export type ContributionInput = {
    direction: 'deposit' | 'withdraw';
    amount: string;
};

const KEYS = ['savings', 'dashboard'];

export function useSavingGoals() {
    const session = useSession();

    return useQuery({
        queryKey: computed(() => ['savings', session.currentFamilyId]),
        queryFn: () => api.get<SavingGoalList>('/savings'),
        enabled: computed(() => session.currentFamilyId !== null),
    });
}

export function useSaveSavingGoal() {
    const invalidate = useInvalidate();

    return useMutation({
        mutationFn: ({
            id,
            input,
        }: {
            id?: number;
            input: SavingGoalInput;
        }) => {
            const body = { ...input, deadline: input.deadline || null };

            return id === undefined
                ? api.post<{ data: SavingGoal }>('/savings', body)
                : api.put<{ data: SavingGoal }>(`/savings/${id}`, body);
        },
        onSuccess: () => invalidate(KEYS),
    });
}

export function useContribute() {
    const invalidate = useInvalidate();

    return useMutation({
        mutationFn: ({ id, input }: { id: number; input: ContributionInput }) =>
            api.post<{ message: string; data: SavingGoal }>(
                `/savings/${id}/contributions`,
                input,
            ),
        onSuccess: () => invalidate(KEYS),
    });
}

export function useDeleteSavingGoal() {
    const invalidate = useInvalidate();

    return useMutation({
        mutationFn: (id: number) => api.delete(`/savings/${id}`),
        onSuccess: () => invalidate(KEYS),
    });
}
