import { computed, toValue } from 'vue';
import type { MaybeRefOrGetter } from 'vue';
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query';
import { api } from '@/core/api';
import type { Schemas } from '@/core/api';
import type { operations } from '@/core/api/schema';
import { useSession } from '@/core/stores/session';

/*
 * Budgets of one period (docs/api-contracts/budgets.md). Realisation,
 * remainder, status, daily allowance and totals all come from the server
 * (BR-F02…F06); the SPA only renders them.
 */

export type Budget = Schemas['BudgetResource'];

type ListResponse =
    operations['v1.budgets.copy']['responses'][200]['content']['application/json'];

export type BudgetPeriod = ListResponse['meta']['period'];

export type BudgetTotals = ListResponse['meta']['totals'];

/** `meta.available_categories`: Scramble cannot type the mapped list yet. */
export type AvailableCategory = {
    id: number;
    name: string;
    parent_name: string | null;
};

export type BudgetList = {
    budgets: Budget[];
    period: BudgetPeriod;
    totals: BudgetTotals;
    availableCategories: AvailableCategory[];
    canManage: boolean;
};

export type BudgetInput = {
    period: string;
    /** null is sent as is: the server answers "Kategori wajib diisi." */
    category_id: number | null;
    amount: string | number;
};

type Response = {
    data: Budget[];
    message?: string;
    meta: Omit<ListResponse['meta'], 'available_categories' | 'copied'> & {
        available_categories: AvailableCategory[];
        copied?: number;
    };
};

function toList(response: Response): BudgetList {
    return {
        budgets: response.data,
        period: response.meta.period,
        totals: response.meta.totals,
        availableCategories: response.meta.available_categories,
        canManage: response.meta.can_manage,
    };
}

function useBudgetMutation<TInput, TResult>(
    call: (input: TInput) => Promise<TResult>,
) {
    const client = useQueryClient();
    const session = useSession();

    return useMutation({
        mutationFn: call,
        // Saving can cross the 80%/100% threshold (BR-F05): the alert shows on
        // the dashboard and in the bell, whose count comes from GET /me.
        onSuccess: () =>
            Promise.all([
                ...['budgets', 'dashboard', 'notifications'].map((key) =>
                    client.invalidateQueries({ queryKey: [key] }),
                ),
                session.load(),
            ]),
    });
}

/** GET /budgets for a period key ("2026-10"), or the current period. */
export function useBudgets(period: MaybeRefOrGetter<string | null>) {
    const session = useSession();

    return useQuery({
        queryKey: computed(() => [
            'budgets',
            session.currentFamilyId,
            toValue(period),
        ]),
        enabled: computed(() => session.currentFamilyId !== null),
        queryFn: async (): Promise<BudgetList> => {
            const key = toValue(period);

            return toList(
                await api.get<Response>('/budgets', {
                    query: key ? { period: key } : {},
                }),
            );
        },
    });
}

/**
 * Create or change one budget. PUT /budgets is idempotent and keeps one
 * budget per category and period (BR-F01); the amount is parsed on the
 * server (BR-A03).
 */
export function useSetBudget() {
    return useBudgetMutation(({ period, category_id, amount }: BudgetInput) =>
        api.put<Response>('/budgets', {
            period,
            budgets: [{ category_id, amount }],
        }),
    );
}

/** BR-F07: copy last period's budgets; safe to repeat. */
export function useCopyBudgets() {
    return useBudgetMutation(async (period: string) => {
        const response = await api.post<Response>('/budgets/copy', {
            period,
        });

        return {
            message: response.message ?? '',
            copied: response.meta.copied ?? 0,
        };
    });
}

export function useDeleteBudget() {
    return useBudgetMutation((id: number) => api.delete(`/budgets/${id}`));
}
