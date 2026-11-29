import { describe, expect, it } from 'vite-plus/test';
import { mount } from '@vue/test-utils';
import BudgetProgress from '../components/BudgetProgress.vue';
import type { Budget } from '../api';
import { barWidth, categoryOptions, rowError } from '../constants';

/*
 * Display rules of one budget (docs/test-cases/budgets.md): numbers are shown
 * as the server sends them, the status colours the bar (BR-F04), an overspent
 * budget keeps its minus remainder and has no daily allowance (BR-F03/F06).
 */
function budget(overrides: Partial<Budget> = {}): Budget {
    return {
        id: 12,
        period: '2026-10',
        category: {
            id: 3,
            name: 'Makanan & Minuman',
            icon: null,
            color: null,
            is_sub_category: false,
            is_archived: false,
        },
        amount: 800_000,
        amount_formatted: 'Rp 800.000',
        spent: 650_000,
        spent_formatted: 'Rp 650.000',
        remaining: 150_000,
        remaining_formatted: 'Rp 150.000',
        percentage: 81.3,
        status: 'warning',
        status_label: 'Waspada',
        daily_allowance: 150_000,
        daily_allowance_formatted: 'Rp 150.000',
        ...overrides,
    };
}

describe('BudgetProgress', () => {
    it('[BUD-01] shows the realisation, percentage and status from the server [BR-F03] [BR-F04]', () => {
        const wrapper = mount(BudgetProgress, {
            props: { budget: budget(), detailed: true },
        });

        expect(wrapper.text()).toContain('Makanan & Minuman');
        expect(wrapper.text()).toContain('650 rb / 800 rb');
        expect(wrapper.get('[data-test="budget-percentage"]').text()).toBe(
            '81,3%',
        );
        expect(wrapper.get('[data-test="budget-status"]').text()).toBe(
            'Waspada',
        );
        expect(wrapper.get('[data-test="budget-daily"]').text()).toBe(
            'Rp 150.000/hari',
        );
        expect(wrapper.find('.bg-warning').exists()).toBe(true);
    });

    it('[BUD-05] marks an overspent budget with a minus remainder and no daily allowance [BR-F03] [BR-F06]', () => {
        const wrapper = mount(BudgetProgress, {
            props: {
                budget: budget({
                    spent: 1_000_000,
                    remaining: -200_000,
                    remaining_formatted: '-Rp 200.000',
                    percentage: 125,
                    status: 'over',
                    status_label: 'Lewat',
                    daily_allowance: 0,
                    daily_allowance_formatted: 'Rp 0',
                }),
                detailed: true,
            },
        });

        const remaining = wrapper.get('[data-test="budget-remaining"]');
        expect(remaining.text()).toBe('-Rp 200.000');
        expect(remaining.classes()).toContain('text-expense');
        expect(wrapper.find('[data-test="budget-daily"]').exists()).toBe(false);
        expect(wrapper.find('.bg-expense').exists()).toBe(true);
    });

    it('[BUD-04] marks a sub-category budget', () => {
        const wrapper = mount(BudgetProgress, {
            props: {
                budget: budget({
                    category: { ...budget().category, is_sub_category: true },
                }),
            },
        });

        expect(wrapper.text()).toContain('↳');
    });
});

describe('budget helpers', () => {
    it('caps the bar at the full width and treats a new budget as empty', () => {
        expect(barWidth(125)).toBe(100);
        expect(barWidth(81.3)).toBe(81.3);
        expect(barWidth(null)).toBe(0);
    });

    it('reads the per-row error of PUT /budgets', () => {
        expect(
            rowError(
                { 'budgets.0.amount': 'Nominal budget minimal 1.' },
                'amount',
            ),
        ).toBe('Nominal budget minimal 1.');
        expect(rowError({}, 'category_id')).toBeUndefined();
    });

    it('indents sub-categories and lets them be found by the parent name', () => {
        expect(
            categoryOptions([
                { id: 4, name: 'Transportasi', parent_name: null },
                { id: 9, name: 'Bensin', parent_name: 'Transportasi' },
            ]),
        ).toEqual([
            { value: 4, label: 'Transportasi', indent: false, keywords: [] },
            {
                value: 9,
                label: 'Bensin',
                indent: true,
                keywords: ['Transportasi'],
            },
        ]);
    });
});
