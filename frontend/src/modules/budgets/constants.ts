import type { SearchableOption } from '@/core/components/form/SearchableSelect.vue';
import type { AvailableCategory, Budget } from './api';

/** Colour tokens per budget status (BR-F04, docs/14 §4). */
export const STATUS_TONE: Record<
    Budget['status'],
    { bar: string; text: string }
> = {
    safe: { bar: 'bg-income', text: 'text-income' },
    warning: { bar: 'bg-warning', text: 'text-warning' },
    over: { bar: 'bg-expense', text: 'text-expense' },
};

/** Width of a progress bar: the server percentage, capped at the full bar. */
export function barWidth(percentage: number | null): number {
    return Math.min(Math.max(percentage ?? 0, 0), 100);
}

/** BudgetInput errors arrive per row of the PUT (`budgets.0.amount`). */
export function rowError(
    errors: Record<string, string>,
    field: 'amount' | 'category_id',
): string | undefined {
    return errors[`budgets.0.${field}`] ?? errors[field];
}

export function deleteConfirmText(categoryName: string): string {
    return `Hapus budget ${categoryName}?`;
}

/** "Add budget" choices: sub-categories indented and findable by their parent. */
export function categoryOptions(
    categories: AvailableCategory[],
): SearchableOption[] {
    return categories.map((category) => ({
        value: category.id,
        label: category.name,
        indent: category.parent_name !== null,
        keywords: category.parent_name ? [category.parent_name] : [],
    }));
}
