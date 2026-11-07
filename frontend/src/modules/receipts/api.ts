import { useMutation, useQuery } from '@tanstack/vue-query';
import { computed, toValue } from 'vue';
import type { MaybeRefOrGetter } from 'vue';
import { api, useInvalidate } from '@/core/api';
import type { Schemas } from '@/core/api';
import { useSession } from '@/core/stores/session';

/* Receipts (docs/api-contracts/receipts.md). */
export type ReceiptItem = {
    id: number;
    name: string;
    qty: number;
    unit_price: number | null;
    total: number;
    category_id: number | null;
};

/** The generated type misreads the item list (built in a closure). */
export type Receipt = Omit<Schemas['ReceiptResource'], 'items'> & {
    items?: ReceiptItem[];
};
export type ReceiptStatus = Receipt['status'];

export type Quota = { used: number; limit: number; remaining: number };

export type DraftInput = {
    merchant: string;
    receipt_date: string;
    /** Typed amounts ("99rb") are parsed by the backend (BR-A03). */
    total: string;
    category_id: number | null;
    wallet_id: number | null;
    items: {
        name: string;
        qty: number | string;
        total: number | string;
        category_id: number | null;
    }[];
};

/** Still being read: the review page polls until this is false. */
export function isReading(status: ReceiptStatus): boolean {
    return status === 'pending' || status === 'processing';
}

export function useReceipts() {
    const session = useSession();

    return useQuery({
        queryKey: computed(() => ['receipts', session.currentFamilyId, 'list']),
        queryFn: () =>
            api.get<{
                data: Receipt[];
                meta: { quota: Quota; max_file_mb: number };
            }>('/receipts'),
        enabled: computed(() => session.currentFamilyId !== null),
    });
}

export function useReceipt(id: MaybeRefOrGetter<number>) {
    const session = useSession();

    return useQuery({
        queryKey: computed(() => [
            'receipts',
            session.currentFamilyId,
            'one',
            toValue(id),
        ]),
        queryFn: () =>
            api
                .get<{ data: Receipt }>(`/receipts/${toValue(id)}`)
                .then((r) => r.data),
        enabled: computed(() => session.currentFamilyId !== null),
        // The reading runs in the background (202); ask again until it is done.
        refetchInterval: (query) =>
            query.state.data && isReading(query.state.data.status)
                ? 2000
                : false,
    });
}

export function useUploadReceipt() {
    const invalidate = useInvalidate();

    return useMutation({
        mutationFn: (file: File) => {
            const body = new FormData();
            body.append('file', file);

            return api.post<{ data: Receipt; meta: { quota: Quota } }>(
                '/receipts',
                body,
            );
        },
        onSuccess: () => invalidate(['receipts']),
    });
}

export function useSaveDraft() {
    const invalidate = useInvalidate();

    return useMutation({
        mutationFn: ({ id, input }: { id: number; input: DraftInput }) =>
            api.patch<{ data: Receipt }>(`/receipts/${id}`, input),
        onSuccess: () => invalidate(['receipts']),
    });
}

export function useConfirmReceipt() {
    const invalidate = useInvalidate();

    return useMutation({
        mutationFn: ({ id, mode }: { id: number; mode: 'total' | 'split' }) =>
            api.post<{ message: string; data: Receipt }>(
                `/receipts/${id}/confirm`,
                { mode },
            ),
        onSuccess: () => invalidate(),
    });
}

export function useRejectReceipt() {
    const invalidate = useInvalidate();

    return useMutation({
        mutationFn: (id: number) =>
            api.delete<{ message: string; data: Receipt }>(`/receipts/${id}`),
        onSuccess: () => invalidate(['receipts']),
    });
}
