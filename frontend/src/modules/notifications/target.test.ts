import { describe, expect, it } from 'vite-plus/test';
import { notificationTarget } from './target';

describe('notificationTarget', () => {
    it('opens the budget page of the alert period [BR-F05]', () => {
        expect(
            notificationTarget({
                kind: 'budget_threshold',
                subject: { budget_id: 12, period: '2026-10' },
            }),
        ).toEqual({ name: 'budgets.index', query: { period: '2026-10' } });
    });

    it('opens the reports page for weekly and monthly summaries', () => {
        expect(
            notificationTarget({
                kind: 'weekly_summary',
                subject: { from: '2026-10-26', to: '2026-11-01' },
            }),
        ).toEqual({
            name: 'reports.index',
            query: { from: '2026-10-26', to: '2026-11-01' },
        });

        expect(
            notificationTarget({
                kind: 'monthly_summary',
                subject: { from: '2026-10-01', to: '2026-10-31' },
            }),
        ).toEqual({
            name: 'reports.index',
            query: { from: '2026-10-01', to: '2026-10-31' },
        });
    });

    it('opens nothing for unknown kinds or a missing period', () => {
        expect(notificationTarget({ kind: 'other', subject: null })).toBe(null);
        expect(
            notificationTarget({
                kind: 'budget_threshold',
                subject: { budget_id: 12 },
            }),
        ).toBe(null);
        expect(notificationTarget({ kind: null, subject: null })).toBe(null);
    });
});
