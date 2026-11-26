import { describe, expect, it } from 'vite-plus/test';
import type { Category } from '../api';
import { categoryOptions, keywordsToText, typeLabel } from '../options';

/*
 * Choice list rules (docs/15 §8): parents first, then their sub-categories
 * indented, keywords searchable, archived ones left out for new records
 * (BR-E03) — except when the page explicitly asks for them.
 */
function category(overrides: Partial<Category> = {}): Category {
    return {
        id: 1,
        type: 'expense',
        name: 'Transportasi',
        parent_id: null,
        icon: null,
        color: null,
        keywords: ['bensin', 'parkir'],
        is_archived: false,
        children: [],
        ...overrides,
    };
}

describe('categoryOptions', () => {
    it('lists a parent and then its sub-categories, indented', () => {
        const options = categoryOptions([
            category({
                children: [
                    category({
                        id: 31,
                        name: 'Ojek Online',
                        parent_id: 1,
                        keywords: ['gojek'],
                    }),
                ],
            }),
        ]);

        expect(options.map((option) => option.label)).toEqual([
            'Transportasi',
            'Ojek Online',
        ]);
        expect(options[1]).toMatchObject({
            value: 31,
            indent: true,
            keywords: ['Transportasi', 'gojek'],
        });
    });

    it('leaves archived categories out unless asked for', () => {
        const tree = [category({ is_archived: true })];

        expect(categoryOptions(tree)).toEqual([]);
        expect(categoryOptions(tree, { includeArchived: true })).toHaveLength(
            1,
        );
    });

    it('drops the category being edited or merged, together with its sub-categories', () => {
        const tree = [
            category({
                children: [category({ id: 31, parent_id: 1, name: 'Ojek' })],
            }),
            category({ id: 2, name: 'Belanja' }),
        ];

        expect(
            categoryOptions(tree, { excludeId: 1 }).map(
                (option) => option.value,
            ),
        ).toEqual([2]);
    });

    it('hides an archived sub-category while its parent stays', () => {
        const options = categoryOptions([
            category({
                children: [
                    category({ id: 31, parent_id: 1, is_archived: true }),
                    category({ id: 32, parent_id: 1, name: 'Parkir' }),
                ],
            }),
        ]);

        expect(options.map((option) => option.value)).toEqual([1, 32]);
    });
});

describe('category helpers', () => {
    it('joins keywords for the form and back', () => {
        expect(keywordsToText(['bensin', 'parkir'])).toBe('bensin, parkir');
        expect(keywordsToText([])).toBe('');
    });

    it('names the types in Indonesian', () => {
        expect(typeLabel('expense')).toBe('Pengeluaran');
        expect(typeLabel('income')).toBe('Pemasukan');
    });
});
