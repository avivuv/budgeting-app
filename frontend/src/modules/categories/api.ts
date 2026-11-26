import { computed } from 'vue';
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query';
import { api } from '@/core/api';
import type { Schemas } from '@/core/api';
import { useSession } from '@/core/stores/session';

/*
 * Category tree of the active family (docs/api-contracts/categories.md).
 * The API returns parents with their children (BR-E01: at most two levels);
 * nothing is sorted or grouped in the SPA.
 */

export type Category = Schemas['CategoryResource'];

export type CategoryType = Category['type'];

export type CategoryInput = {
    type: CategoryType;
    name: string;
    parent_id: number | null;
    keywords: string;
};

export type CategoryTree = {
    /** Parents, each with `children`. */
    all: Category[];
    expense: Category[];
    income: Category[];
};

type CategoryListResponse = { data: Category[] };

function useCategoryMutation<TInput>(
    call: (input: TInput) => Promise<unknown>,
): ReturnType<typeof useMutation<unknown, Error, TInput>> {
    const client = useQueryClient();

    return useMutation({
        mutationFn: call,
        // Category names, options and reports are all built from this tree.
        onSuccess: () =>
            Promise.all(
                ['categories', 'transactions', 'budgets', 'reports'].map(
                    (key) => client.invalidateQueries({ queryKey: [key] }),
                ),
            ),
    });
}

/** Whole tree, archived categories included, split by type for the page. */
export function useCategories() {
    const session = useSession();

    return useQuery({
        queryKey: computed(() => [
            'categories',
            session.currentFamilyId,
            'all',
        ]),
        enabled: computed(() => session.currentFamilyId !== null),
        queryFn: async (): Promise<CategoryTree> => {
            const response = await api.get<CategoryListResponse>(
                '/categories',
                {
                    query: { include_archived: true },
                },
            );

            return {
                all: response.data,
                expense: response.data.filter(
                    (category) => category.type === 'expense',
                ),
                income: response.data.filter(
                    (category) => category.type === 'income',
                ),
            };
        },
    });
}

export function useCreateCategory() {
    return useCategoryMutation((input: CategoryInput) =>
        api.post<{ data: Category }>('/categories', input),
    );
}

export function useUpdateCategory() {
    return useCategoryMutation(
        ({ id, ...input }: CategoryInput & { id: number }) =>
            api.put<{ data: Category }>(`/categories/${id}`, input),
    );
}

/** Archived categories take no new transactions (BR-E03). */
export function useArchiveCategory() {
    return useCategoryMutation(
        ({ id, archived }: { id: number; archived: boolean }) =>
            api.patch<{ data: Category }>(`/categories/${id}/archive`, {
                archived,
            }),
    );
}

/** Move transactions and budgets to the target, then delete the source (BR-E03). */
export function useMergeCategory() {
    return useCategoryMutation(
        ({ id, target_id }: { id: number; target_id: number }) =>
            api.post<{ data: Category; meta: { moved_transactions: number } }>(
                `/categories/${id}/merge`,
                { target_id },
            ),
    );
}

export function useDeleteCategory() {
    return useCategoryMutation((id: number) => api.delete(`/categories/${id}`));
}
