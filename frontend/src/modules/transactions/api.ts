import { computed } from 'vue';
import type { MaybeRefOrGetter } from 'vue';
import { toValue } from 'vue';
import {
    useInfiniteQuery,
    useMutation,
    useQuery,
    useQueryClient,
} from '@tanstack/vue-query';
import { api } from '@/core/api';
import type { Schemas } from '@/core/api';
import { useSession } from '@/core/stores/session';

/*
 * Transactions of the active family (docs/api-contracts/transactions.md).
 * Totals, daily subtotals and "can I edit this" all come from the server
 * (INV-06, BR-B09); the SPA only renders them.
 */

export type Transaction = Schemas['TransactionResource'];
export type TransactionType = Transaction['type'];

/** GET /transactions query (docs/api-contracts/transactions.md). */
export type TransactionFilters = {
    from?: string;
    to?: string;
    type?: TransactionType;
    source?: Transaction['source'];
    /** Typed amounts like "50rb" are parsed by the server (BR-A03). */
    min?: number | string;
    max?: number | string;
    q?: string;
    sort?: 'date' | '-date' | 'amount' | '-amount';
    per_page?: number;
    category_id?: number[];
    wallet_id?: number[];
    user_id?: number[];
    tag?: string[];
};

export type Totals = {
    income: number;
    expense: number;
    income_formatted: string;
    expense_formatted: string;
    net_formatted: string;
};

export type DailyTotals = Record<
    string,
    {
        income: number;
        expense: number;
        income_formatted: string;
        expense_formatted: string;
    }
>;

export type TransactionPage = {
    data: Transaction[];
    meta: {
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        totals: Totals;
        daily: DailyTotals;
    };
};

export type ParsedTransaction = {
    line: string;
    type: TransactionType;
    type_label: string;
    amount: number | null;
    amount_formatted: string | null;
    date: string | null;
    date_formatted: string | null;
    wallet_id: number | null;
    wallet_name: string | null;
    to_wallet_id: number | null;
    to_wallet_name: string | null;
    category_id: number | null;
    category_name: string | null;
    category_source: string | null;
    note: string | null;
    tags: string[];
    missing: string[];
    complete: boolean;
};

export type HistoryEntry = {
    event: 'created' | 'updated' | 'deleted';
    title: string;
    who: string;
    at: string;
    changes: { field: string; old: string; new: string }[];
};

export type BulkResult = {
    message: string;
    meta: { affected: number };
};

export type TransactionSaveResult = {
    data: Transaction;
    meta: { warnings: string[] };
};

export type TransactionInput = {
    type: TransactionType;
    amount: string;
    date: string;
    wallet_id: number | null;
    to_wallet_id: number | null;
    category_id: number | null;
    note: string;
    tags: string;
};

const listKey = (familyId: number | null) =>
    ['transactions', familyId, 'list'] as const;

function serializeFilters(
    filters: TransactionFilters,
): Record<string, unknown> {
    const query: Record<string, unknown> = {};

    for (const [key, value] of Object.entries(filters)) {
        const empty =
            value === undefined ||
            value === null ||
            value === '' ||
            (Array.isArray(value) && value.length === 0);

        if (!empty) {
            // Laravel reads `category_id[]=1`; ofetch writes arrays as `key[0]=`.
            query[`${key}${Array.isArray(value) ? '[]' : ''}`] = value;
        }
    }

    return query;
}

function useTransactionMutation<TInput>(
    call: (input: TInput) => Promise<unknown>,
): ReturnType<typeof useMutation<unknown, Error, TInput>> {
    const client = useQueryClient();

    return useMutation({
        mutationFn: call,
        // A transaction moves wallets, the dashboard, budgets and reports.
        onSuccess: () =>
            Promise.all(
                [
                    'transactions',
                    'wallets',
                    'summary',
                    'dashboard',
                    'budgets',
                    'reports',
                    'tags',
                ].map((key) => client.invalidateQueries({ queryKey: [key] })),
            ),
    });
}

/** First page of a filtered list (desktop paging). */
export function useTransactions(filters: MaybeRefOrGetter<TransactionFilters>) {
    const session = useSession();

    return useQuery({
        queryKey: computed(() => [
            ...listKey(session.currentFamilyId),
            toValue(filters),
        ]),
        enabled: computed(() => session.currentFamilyId !== null),
        queryFn: () =>
            api.get<TransactionPage>('/transactions', {
                query: serializeFilters(toValue(filters)),
            }),
        // Keep the previous rows while the next filter loads, so the table
        // does not jump; the totals update with the answer.
        placeholderData: (previous) => previous,
    });
}

/** Phone list: pages appended while scrolling, dates grouped by the caller. */
export function useTransactionPages(
    filters: MaybeRefOrGetter<TransactionFilters>,
) {
    const session = useSession();

    return useInfiniteQuery({
        queryKey: computed(() => [
            ...listKey(session.currentFamilyId),
            'infinite',
            toValue(filters),
        ]),
        enabled: computed(() => session.currentFamilyId !== null),
        initialPageParam: 1,
        queryFn: ({ pageParam }) =>
            api.get<TransactionPage>('/transactions', {
                query: {
                    ...serializeFilters(toValue(filters)),
                    page: pageParam,
                },
            }),
        getNextPageParam: (lastPage) =>
            lastPage.meta.current_page < lastPage.meta.last_page
                ? lastPage.meta.current_page + 1
                : undefined,
    });
}

/** One transaction; `id` null means the create form, which never asks. */
export function useTransaction(id: MaybeRefOrGetter<number | null>) {
    const session = useSession();

    return useQuery({
        queryKey: computed(() => [
            'transactions',
            session.currentFamilyId,
            'one',
            toValue(id),
        ]),
        enabled: computed(
            () => session.currentFamilyId !== null && toValue(id) !== null,
        ),
        queryFn: () =>
            api
                .get<{ data: Transaction }>(`/transactions/${toValue(id)}`)
                .then((response) => response.data),
    });
}

/** Change log for the edit form's history card (30 days, BR-B14). */
export function useTransactionHistory(id: MaybeRefOrGetter<number | null>) {
    const session = useSession();

    return useQuery({
        queryKey: computed(() => [
            'transactions',
            session.currentFamilyId,
            'history',
            toValue(id),
        ]),
        enabled: computed(
            () => session.currentFamilyId !== null && toValue(id) !== null,
        ),
        queryFn: () =>
            api
                .get<{ data: HistoryEntry[] }>(
                    `/transactions/${toValue(id)}/history`,
                )
                .then((response) => response.data),
    });
}

/** Tag suggestions for the form (alphabetical, family-wide). */
export function useTags() {
    const session = useSession();

    return useQuery({
        queryKey: computed(() => ['tags', session.currentFamilyId]),
        enabled: computed(() => session.currentFamilyId !== null),
        queryFn: () =>
            api
                .get<{ data: string[] }>('/tags')
                .then((response) => response.data),
    });
}

/** Quick entry: text → preview, nothing is saved (BR-B12). */
export function useParseTransaction() {
    return useMutation({
        mutationFn: (text: string) =>
            api
                .post<{ data: ParsedTransaction[] }>('/transactions/parse', {
                    text,
                })
                .then((response) => response.data),
    });
}

export function useCreateTransaction() {
    return useTransactionMutation((input: TransactionInput) =>
        api.post<TransactionSaveResult>('/transactions', input),
    );
}

export function useUpdateTransaction() {
    return useTransactionMutation(
        ({ id, ...input }: TransactionInput & { id: number }) =>
            api.put<TransactionSaveResult>(`/transactions/${id}`, input),
    );
}

export function useDeleteTransaction() {
    return useTransactionMutation((id: number) =>
        api.delete(`/transactions/${id}`),
    );
}

/** All or nothing on the server: one unauthorized id changes nothing (BR-B09). */
export function useBulkTransactions() {
    return useTransactionMutation(
        (input: {
            action: 'delete' | 'category';
            ids: number[];
            category_id?: number;
        }) =>
            api.post<{ message: string; meta: { affected: number } }>(
                '/transactions/bulk',
                input,
            ),
    );
}
