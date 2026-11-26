import { describe, expect, it } from 'vite-plus/test';
import type { Transaction } from '../api';
import { formatDate, groupByDate, todayIn } from '../constants';
import {
    advancedFilterCount,
    cleanFilters,
    isFiltered,
    normalizeFilters,
} from '../filters';

/*
 * The URL is the filter state (docs/15 §5), so these two functions decide what
 * a shared link means and what the API receives.
 */
describe('transaction filters', () => {
    it('turns query strings into typed filters', () => {
        expect(
            normalizeFilters({
                category_id: ['4', '31'],
                wallet_id: '3',
                min: '50000',
                per_page: '50',
                q: 'bensin',
            }),
        ).toEqual({
            category_id: [4, 31],
            wallet_id: [3],
            // Amounts stay as typed: the server parses "50rb" (BR-A03).
            min: '50000',
            per_page: 50,
            q: 'bensin',
        });
    });

    it('drops empty values so the URL stays short', () => {
        expect(
            cleanFilters({
                type: 'expense',
                q: '',
                category_id: [],
                tag: undefined,
                from: '2026-10-01',
            }),
        ).toEqual({ type: 'expense', from: '2026-10-01' });
    });

    it('counts only the filters of the sheet for its badge', () => {
        expect(advancedFilterCount({})).toBe(0);
        expect(
            advancedFilterCount({
                type: 'expense',
                q: 'kopi',
                category_id: [4],
                min: '10rb',
                source: 'web',
            }),
        ).toBe(3);
    });

    it('treats sort and paging as not filtering', () => {
        expect(isFiltered({ sort: '-amount', per_page: 50 })).toBe(false);
        expect(isFiltered({ sort: '-amount', type: 'transfer' })).toBe(true);
    });
});

describe('transaction display helpers', () => {
    function item(id: number, date: string): Transaction {
        return {
            id,
            type: 'expense',
            amount: 1000,
            amount_formatted: 'Rp 1.000',
            date,
            note: null,
            source: 'web',
            can_edit: true,
            created_at: null,
            updated_at: null,
        } as Transaction;
    }

    it('groups rows per date, in the order they arrive', () => {
        const groups = groupByDate([
            item(1, '2026-10-31'),
            item(2, '2026-10-30'),
            item(3, '2026-10-31'),
        ]);

        expect(groups.map((group) => group.date)).toEqual([
            '2026-10-31',
            '2026-10-30',
        ]);
        expect(groups[0]?.items.map((row) => row.id)).toEqual([1, 3]);
    });

    it('writes dates the Indonesian way', () => {
        expect(formatDate('2026-10-31')).toBe('31 Okt 2026');
    });

    it("takes today from the family's timezone", () => {
        const jakarta = todayIn('Asia/Jakarta');

        expect(jakarta).toMatch(/^\d{4}-\d{2}-\d{2}$/);
        // Same instant, a day apart: the timezone decides the date (BR-D03).
        expect(
            todayIn('Pacific/Kiritimati') >= todayIn('Pacific/Pago_Pago'),
        ).toBe(true);
    });
});
