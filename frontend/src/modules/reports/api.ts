import { useQuery } from '@tanstack/vue-query';
import { computed, toValue } from 'vue';
import type { MaybeRefOrGetter } from 'vue';
import { api } from '@/core/api';
import type { Schemas } from '@/core/api';
import type { operations } from '@/core/api/schema';
import { useSession } from '@/core/stores/session';
import { filtersToQuery } from './filters';
import type { ReportFilters } from './filters';

/*
 * Reports (docs/api-contracts/reports.md). Every number, total and range
 * comes from the same service as the exports and the bot (INV-03); the SPA
 * only lays it out.
 */
type ShowResponse =
    operations['v1.reports.show']['responses'][200]['content']['application/json'];

export type ReportTab = Schemas['ReportTab'];
export type ReportMeta = ShowResponse['meta'];
export type Preset = ReportMeta['presets'][number];
export type Money = Schemas['MoneyResource'];

/** `rows` of each report. */
export type ReportRows = {
    cashflow: Schemas['CashflowRowResource'][];
    categories: Schemas['CategoryRowResource'][];
    members: Schemas['MemberRowResource'][];
    wallets: Schemas['WalletMovementResource'][];
    budget: Schemas['BudgetResource'][];
    yearly: Schemas['YearlyReportResource'];
    merchants: Schemas['RankedRowResource'][];
    tags: Schemas['RankedRowResource'][];
};

export type Report = Omit<ShowResponse['data'], 'rows'> & {
    rows: ReportRows[ReportTab];
};

export function useReport(filters: MaybeRefOrGetter<ReportFilters>) {
    const session = useSession();

    return useQuery({
        queryKey: computed(() => [
            'reports',
            session.currentFamilyId,
            filtersToQuery(toValue(filters)),
        ]),
        enabled: computed(() => session.currentFamilyId !== null),
        // Keep the last report on screen while the next one loads.
        placeholderData: (previous) => previous,
        queryFn: () => {
            const { tab, ...query } = filtersToQuery(toValue(filters));

            return api.get<ShowResponse>(`/reports/${tab ?? 'cashflow'}`, {
                query,
            });
        },
    });
}

/**
 * Download link of the report on screen, with the same filter. A plain
 * link: the browser sends the session cookie and saves the file.
 */
export function exportUrl(
    filters: ReportFilters,
    format: 'xlsx' | 'pdf',
): string {
    const { tab, ...query } = filtersToQuery(filters);
    const params = new URLSearchParams({ ...query, format });

    return `/api/v1/reports/${tab ?? 'cashflow'}/export?${params.toString()}`;
}
