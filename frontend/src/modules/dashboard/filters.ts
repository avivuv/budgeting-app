import type { LocationQuery, RouteLocationRaw } from 'vue-router';
import type { TransactionFilters } from '@/modules/transactions';
import type { DashboardFilters, Period } from './api';

/*
 * The dashboard filter lives in the URL (?period=2026-10&wallet_id=3&user_id=5,
 * docs/15 §5), so a view can be bookmarked and the back button works.
 */

function positiveId(value: unknown): number | null {
    const id = Number(Array.isArray(value) ? value[0] : value);

    return Number.isInteger(id) && id > 0 ? id : null;
}

export function filtersFromQuery(query: LocationQuery): DashboardFilters {
    const period = Array.isArray(query.period) ? query.period[0] : query.period;

    return {
        period: typeof period === 'string' && period !== '' ? period : null,
        wallet_id: positiveId(query.wallet_id),
        user_id: positiveId(query.user_id),
    };
}

/** Only what is actually filtered ends up in the URL. */
export function filtersToQuery(
    filters: DashboardFilters,
): Record<string, string> {
    const query: Record<string, string> = {};

    if (filters.period) {
        query.period = filters.period;
    }
    if (filters.wallet_id) {
        query.wallet_id = String(filters.wallet_id);
    }
    if (filters.user_id) {
        query.user_id = String(filters.user_id);
    }

    return query;
}

/** Same URL, so moving there would only cancel a navigation in progress. */
export function sameFilters(a: DashboardFilters, b: DashboardFilters): boolean {
    return (
        JSON.stringify(filtersToQuery(a)) === JSON.stringify(filtersToQuery(b))
    );
}

/**
 * Drill-down: the transactions behind a number, i.e. the same period and
 * wallet/member filter plus what was clicked (docs/07 §2).
 */
export function transactionsLink(
    period: Pick<Period, 'start' | 'end'>,
    filters: DashboardFilters,
    extra: Pick<TransactionFilters, 'type' | 'category_id'> = {},
): RouteLocationRaw {
    const query: Record<string, string | string[]> = {
        from: period.start,
        to: period.end,
    };

    if (filters.wallet_id) {
        query.wallet_id = [String(filters.wallet_id)];
    }
    if (filters.user_id) {
        query.user_id = [String(filters.user_id)];
    }
    if (extra.type) {
        query.type = extra.type;
    }
    if (extra.category_id?.length) {
        query.category_id = extra.category_id.map(String);
    }

    return { name: 'transactions.index', query };
}
