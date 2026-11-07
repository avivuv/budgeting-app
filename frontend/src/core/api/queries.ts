import { useQueryClient } from '@tanstack/vue-query';
import { toast } from 'vue-sonner';
import { ApiError } from './errors';

/*
 * Query keys start with the resource name, then the active family:
 * ['wallets', familyId, ...]. A change to money (wallet, transaction, …)
 * refreshes everything that shows money, so totals never disagree.
 */
export const MONEY_KEYS = [
    'wallets',
    'summary',
    'dashboard',
    'transactions',
    'budgets',
    'reports',
] as const;

export function useInvalidate() {
    const queryClient = useQueryClient();

    return (keys: readonly string[] = MONEY_KEYS): Promise<void> =>
        Promise.all(
            keys.map((key) =>
                queryClient.invalidateQueries({ queryKey: [key] }),
            ),
        ).then(() => undefined);
}

/**
 * Message of a failed action as a toast. 422 rules without a form field
 * (e.g. "Dompet sudah memiliki transaksi…") end up here.
 */
export function toastError(error: unknown): void {
    if (error instanceof ApiError && error.status === 422) {
        toast.error(error.message);
    }
    // Other statuses were already announced by the client (docs/15 §5.1).
}
