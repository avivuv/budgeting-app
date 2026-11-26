import type { SearchableOption } from '@/core/components/form/SearchableSelect.vue';
import type { Category } from './api';

/*
 * Category choices for selects (docs/15 §8): parents followed by their
 * sub-categories (indented), keywords searchable — typing "bensin" finds
 * "Transportasi". Archived categories are left out for new records (BR-E03).
 */
export function categoryOptions(
    tree: Category[],
    options: { includeArchived?: boolean; excludeId?: number } = {},
): SearchableOption[] {
    const visible = (category: Category) =>
        (options.includeArchived || !category.is_archived) &&
        category.id !== options.excludeId;

    return tree.filter(visible).flatMap((parent) => [
        { value: parent.id, label: parent.name, keywords: parent.keywords },
        ...(parent.children ?? []).filter(visible).map((child) => ({
            value: child.id,
            label: child.name,
            indent: true,
            keywords: [parent.name, ...child.keywords],
        })),
    ]);
}

/** "bensin, parkir" ⇄ keywords array (the API accepts both forms). */
export function keywordsToText(keywords: string[]): string {
    return keywords.join(', ');
}

/** Indonesian name of a category type, for tabs and labels. */
export function typeLabel(type: Category['type']): string {
    return type === 'expense' ? 'Pengeluaran' : 'Pemasukan';
}
