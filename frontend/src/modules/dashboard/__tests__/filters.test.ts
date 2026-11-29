import { describe, expect, it } from 'vite-plus/test';
import {
    filtersFromQuery,
    filtersToQuery,
    sameFilters,
    transactionsLink,
} from '../filters';
import { barWidth } from '../widgets';

/*
 * Dashboard filter in the URL and the drill-down to transactions
 * (docs/test-cases/reports.md, docs/07 §2).
 */
const october = { start: '2026-10-01', end: '2026-10-31' };

describe('dashboard filters', () => {
    it('reads period, wallet and member from the URL and ignores junk', () => {
        expect(
            filtersFromQuery({
                period: '2026-10',
                wallet_id: '3',
                user_id: '5',
            }),
        ).toEqual({ period: '2026-10', wallet_id: 3, user_id: 5 });

        expect(
            filtersFromQuery({ period: '', wallet_id: 'abc', user_id: '-1' }),
        ).toEqual({ period: null, wallet_id: null, user_id: null });
    });

    it('writes only what is filtered back to the URL', () => {
        expect(
            filtersToQuery({ period: null, wallet_id: 3, user_id: null }),
        ).toEqual({ wallet_id: '3' });
        expect(
            filtersToQuery({ period: '2026-09', wallet_id: null, user_id: 5 }),
        ).toEqual({ period: '2026-09', user_id: '5' });
    });

    it('opens the transactions of the period with the same filter plus the clicked category', () => {
        expect(
            transactionsLink(
                october,
                { period: '2026-10', wallet_id: 3, user_id: 5 },
                { type: 'expense', category_id: [7] },
            ),
        ).toEqual({
            name: 'transactions.index',
            query: {
                from: '2026-10-01',
                to: '2026-10-31',
                wallet_id: ['3'],
                user_id: ['5'],
                type: 'expense',
                category_id: ['7'],
            },
        });
    });

    it('opens all transactions of the period without a filter', () => {
        expect(
            transactionsLink(october, {
                period: null,
                wallet_id: null,
                user_id: null,
            }),
        ).toEqual({
            name: 'transactions.index',
            query: { from: '2026-10-01', to: '2026-10-31' },
        });
    });

    it('tells an unchanged filter from a changed one', () => {
        const base = { period: '2026-10', wallet_id: 3, user_id: null };

        expect(sameFilters(base, { ...base })).toBe(true);
        expect(sameFilters(base, { ...base, wallet_id: null })).toBe(false);
        expect(sameFilters(base, { ...base, period: null })).toBe(false);
        // An empty select reports '' instead of null: still the same URL.
        expect(
            sameFilters(
                { period: null, wallet_id: null, user_id: null },
                {
                    period: '',
                    wallet_id: '' as unknown as null,
                    user_id: null,
                },
            ),
        ).toBe(true);
    });

    it('keeps share bars within the bar', () => {
        expect(barWidth(null)).toBe(0);
        expect(barWidth(42.5)).toBe(42.5);
        expect(barWidth(130)).toBe(100);
    });
});
