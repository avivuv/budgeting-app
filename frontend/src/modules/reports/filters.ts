import type { LocationQuery } from 'vue-router';
import type { ReportTab } from './api';

/*
 * The report filter lives in the URL (?tab=categories&from=…&to=…&type=income,
 * docs/15 §5), so a report can be bookmarked and shared. Missing values are
 * left to the server (current period, expense, the year of `to`).
 */
export type ReportFilters = {
    tab: ReportTab;
    from: string | null;
    to: string | null;
    year: number | null;
    type: 'expense' | 'income' | null;
};

export const REPORT_TABS: readonly ReportTab[] = [
    'cashflow',
    'categories',
    'members',
    'wallets',
    'budget',
    'yearly',
    'merchants',
    'tags',
];

const DATE = /^\d{4}-\d{2}-\d{2}$/;

function first(value: LocationQuery[string]): string | null {
    const item = Array.isArray(value) ? value[0] : value;

    return typeof item === 'string' && item !== '' ? item : null;
}

export function filtersFromQuery(query: LocationQuery): ReportFilters {
    const tab = first(query.tab);
    const from = first(query.from);
    const to = first(query.to);
    const year = Number(first(query.year));
    const type = first(query.type);

    return {
        tab: REPORT_TABS.includes(tab as ReportTab)
            ? (tab as ReportTab)
            : 'cashflow',
        from: from && DATE.test(from) ? from : null,
        to: to && DATE.test(to) ? to : null,
        year: Number.isInteger(year) && year >= 2000 ? year : null,
        type: type === 'income' || type === 'expense' ? type : null,
    };
}

/**
 * Only what applies to the report ends up in the URL and the request:
 * the year only for the yearly report, the type only for categories.
 */
export function filtersToQuery(filters: ReportFilters): Record<string, string> {
    const query: Record<string, string> = { tab: filters.tab };

    if (filters.tab === 'yearly') {
        if (filters.year) {
            query.year = String(filters.year);
        }

        return query;
    }
    if (filters.from && filters.to) {
        query.from = filters.from;
        query.to = filters.to;
    }
    if (filters.tab === 'categories' && filters.type) {
        query.type = filters.type;
    }

    return query;
}
