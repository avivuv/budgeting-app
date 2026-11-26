import type { TransactionFilters } from './api';

const ID_LISTS = ['category_id', 'wallet_id', 'user_id'] as const;

/**
 * The URL is the single source of filter state (docs/15 §5): a page link can
 * be bookmarked and shared, and the router query feeds the API call.
 */
export function normalizeFilters(
    raw: Record<string, unknown>,
): TransactionFilters {
    const filters: Record<string, unknown> = { ...raw };

    for (const key of ID_LISTS) {
        if (raw[key] !== undefined) {
            filters[key] = ([] as unknown[])
                .concat(raw[key])
                .map(Number)
                .filter((id) => Number.isInteger(id) && id > 0);
        }
    }

    if (raw.tag !== undefined) {
        filters.tag = ([] as unknown[]).concat(raw.tag).map(String);
    }

    if (raw.per_page !== undefined) {
        filters.per_page = Number(raw.per_page);
    }

    // min/max stay as typed ("100rb", "1jt"): the server parses them (BR-A03).
    for (const key of ['min', 'max'] as const) {
        if (raw[key] === undefined || raw[key] === null || raw[key] === '') {
            delete filters[key];
        }
    }

    return filters as TransactionFilters;
}

/** Drops empty values so the URL only carries what is actually filtered. */
export function cleanFilters(
    filters: TransactionFilters,
): Record<string, string | number | (string | number)[]> {
    const query: Record<string, string | number | (string | number)[]> = {};

    for (const [key, value] of Object.entries(filters)) {
        const empty =
            value === undefined ||
            value === null ||
            value === '' ||
            (Array.isArray(value) && value.length === 0);

        if (!empty) {
            query[key] = value as string | number | (string | number)[];
        }
    }

    return query;
}

/** Number of filters hidden behind the "Filter" sheet (for its badge). */
export function advancedFilterCount(filters: TransactionFilters): number {
    return [
        filters.category_id?.length,
        filters.wallet_id?.length,
        filters.user_id?.length,
        filters.tag?.length,
        filters.source,
        filters.min,
        filters.max,
    ].filter((value) => value !== undefined && value !== 0 && value !== '')
        .length;
}

/** Filters are active when anything but sorting/paging is set. */
export function isFiltered(filters: TransactionFilters): boolean {
    return (
        Object.keys(
            cleanFilters({ ...filters, sort: undefined, per_page: undefined }),
        ).length > 0
    );
}
