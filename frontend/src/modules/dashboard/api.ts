import { useQuery } from '@tanstack/vue-query';
import { computed, toValue } from 'vue';
import type { MaybeRefOrGetter } from 'vue';
import { api } from '@/core/api';
import type { Schemas } from '@/core/api';
import { useSession } from '@/core/stores/session';

/*
 * Summary and dashboard widgets (docs/api-contracts/reports.md). Every
 * number comes from the same service as the bot and the exports (INV-03);
 * the SPA only draws it.
 */
export type Period = Schemas['PeriodResource'];

export type Stat = Schemas['StatResource'];

export type Summary = {
    period: Period;
    summary: Schemas['DashboardSummaryResource'];
};

/** Filter of the dashboard, kept in the URL (docs/15 §5). */
export type DashboardFilters = {
    period: string | null;
    wallet_id: number | null;
    user_id: number | null;
};

/** `data` of each GET /dashboard/{widget}. */
export type Widgets = {
    cashflow: Schemas['CashflowPointResource'][];
    categories: Schemas['CategorySliceResource'][];
    trend: Schemas['TrendPointResource'][];
    members: Schemas['MemberTotalResource'][];
    wallets: Schemas['WalletBalanceResource'][];
    budgets: Schemas['BudgetResource'][];
    goals: Schemas['SavingGoalItemResource'][];
    recent: Schemas['TransactionResource'][];
    insights: string[];
};

export type Widget = keyof Widgets;

export type MemberOption = Pick<Schemas['MemberResource'], 'id' | 'name'>;

function query(filters: DashboardFilters): Record<string, string | number> {
    const result: Record<string, string | number> = {};

    if (filters.period) {
        result.period = filters.period;
    }
    if (filters.wallet_id) {
        result.wallet_id = filters.wallet_id;
    }
    if (filters.user_id) {
        result.user_id = filters.user_id;
    }

    return result;
}

/** GET /summary for the filter (a period key like "2026-10", or the current one). */
export function useSummary(filters: MaybeRefOrGetter<DashboardFilters>) {
    const session = useSession();

    return useQuery({
        queryKey: computed(() => [
            'summary',
            session.currentFamilyId,
            query(toValue(filters)),
        ]),
        // Not while signing out or before a family exists.
        enabled: computed(() => session.currentFamilyId !== null),
        queryFn: () =>
            api
                .get<{ data: Summary }>('/summary', {
                    query: query(toValue(filters)),
                })
                .then((response) => response.data),
    });
}

/**
 * One widget. Each one is its own request, so a slow chart does not hold up
 * the rest of the page.
 */
export function useWidget<W extends Widget>(
    widget: W,
    filters: MaybeRefOrGetter<DashboardFilters>,
    /** Widgets load after the summary, so the first figures show sooner. */
    ready: MaybeRefOrGetter<boolean> = true,
) {
    const session = useSession();

    return useQuery({
        queryKey: computed(() => [
            'dashboard',
            session.currentFamilyId,
            widget,
            query(toValue(filters)),
        ]),
        enabled: computed(
            () => session.currentFamilyId !== null && toValue(ready),
        ),
        queryFn: () =>
            api
                .get<{
                    data: Widgets[W];
                    meta: { period: Period };
                }>(`/dashboard/${widget}`, { query: query(toValue(filters)) })
                .then((response) => response.data),
    });
}

/** Members of the active family, for the "recorded by" filter. */
export function useMemberOptions() {
    const session = useSession();

    return useQuery({
        queryKey: computed(() => ['members', session.currentFamilyId]),
        enabled: computed(() => session.currentFamilyId !== null),
        queryFn: () =>
            api
                .get<{ data: Schemas['MemberResource'][] }>('/members')
                .then((response): MemberOption[] =>
                    response.data.map(({ id, name }) => ({ id, name })),
                ),
    });
}
