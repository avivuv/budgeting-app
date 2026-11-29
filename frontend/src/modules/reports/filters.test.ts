import { describe, expect, it } from 'vite-plus/test';
import { filtersFromQuery, filtersToQuery } from './filters';

/* Report filter in the URL (docs/test-cases/reports.md). */
describe('report filters', () => {
    it('reads the report, range, year and type and ignores junk', () => {
        expect(
            filtersFromQuery({
                tab: 'categories',
                from: '2026-10-01',
                to: '2026-10-31',
                type: 'income',
            }),
        ).toEqual({
            tab: 'categories',
            from: '2026-10-01',
            to: '2026-10-31',
            year: null,
            type: 'income',
        });

        expect(
            filtersFromQuery({
                tab: 'nope',
                from: '1/10/2026',
                year: 'abc',
                type: 'transfer',
            }),
        ).toEqual({
            tab: 'cashflow',
            from: null,
            to: null,
            year: null,
            type: null,
        });
    });

    it('sends only what applies to the report', () => {
        const base = {
            from: '2026-10-01',
            to: '2026-10-31',
            year: 2025,
            type: 'income' as const,
        };

        expect(filtersToQuery({ ...base, tab: 'yearly' })).toEqual({
            tab: 'yearly',
            year: '2025',
        });
        expect(filtersToQuery({ ...base, tab: 'categories' })).toEqual({
            tab: 'categories',
            from: '2026-10-01',
            to: '2026-10-31',
            type: 'income',
        });
        expect(filtersToQuery({ ...base, tab: 'members' })).toEqual({
            tab: 'members',
            from: '2026-10-01',
            to: '2026-10-31',
        });
        // Half a range is left to the server default (current period).
        expect(filtersToQuery({ ...base, tab: 'members', to: null })).toEqual({
            tab: 'members',
        });
    });
});
