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
