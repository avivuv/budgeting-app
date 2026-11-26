import { computed } from 'vue';
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query';
import { api } from '@/core/api';
import type { Schemas } from '@/core/api';
import { useSession } from '@/core/stores/session';

/*
 * Wallets of the active family (docs/api-contracts/wallets.md). Balances and
 * the total come from the server (BR-C01/C02); nothing is summed in the SPA.
 */

export type Wallet = Schemas['WalletResource'];

export type WalletTypeOption = {
    value: Wallet['type'];
    label: string;
};

export type WalletList = {
    wallets: Wallet[];
    totalBalance: number;
    totalBalanceFormatted: string;
    walletTypes: WalletTypeOption[];
};

export type WalletInput = {
    name: string;
    type: Wallet['type'];
    initial_balance: string | number;
    color?: string | null;
    icon?: string | null;
};

function useWalletMutation<TInput>(
    call: (input: TInput) => Promise<unknown>,
): ReturnType<typeof useMutation<unknown, Error, TInput>> {
    const client = useQueryClient();

    return useMutation({
        mutationFn: call,
        // A wallet change moves balances everywhere: summary, dashboard,
        // reports and budgets are built from them (INV-02).
        onSuccess: () =>
            Promise.all(
                ['wallets', 'summary', 'dashboard', 'reports', 'budgets'].map(
                    (key) => client.invalidateQueries({ queryKey: [key] }),
                ),
            ),
    });
}

/** Every wallet of the family, archived ones included, plus type choices. */
export function useWallets() {
    const session = useSession();

    return useQuery({
        queryKey: computed(() => ['wallets', session.currentFamilyId, 'all']),
        enabled: computed(() => session.currentFamilyId !== null),
        queryFn: async (): Promise<WalletList> => {
            const response = await api.get<{
                data: Wallet[];
                meta: {
                    total_balance: number;
                    total_balance_formatted: string;
                    wallet_types: WalletTypeOption[];
                };
            }>('/wallets', { query: { include_archived: true } });

            return {
                wallets: response.data,
                totalBalance: response.meta.total_balance,
                totalBalanceFormatted: response.meta.total_balance_formatted,
                walletTypes: response.meta.wallet_types,
            };
        },
    });
}

export function useCreateWallet() {
    return useWalletMutation((input: WalletInput) =>
        api.post<{ data: Wallet }>('/wallets', input),
    );
}

export function useUpdateWallet() {
    return useWalletMutation(({ id, ...input }: WalletInput & { id: number }) =>
        api.put<{ data: Wallet }>(`/wallets/${id}`, input),
    );
}

/** Archive (BR-C02) or bring a wallet back; archived ones take no new entries (BR-B05). */
export function useArchiveWallet() {
    return useWalletMutation(
        ({ id, archived }: { id: number; archived: boolean }) =>
            api.patch<{ data: Wallet }>(`/wallets/${id}/archive`, { archived }),
    );
}

/** Only a wallet without transactions can be deleted (BR-C05). */
export function useDeleteWallet() {
    return useWalletMutation((id: number) => api.delete(`/wallets/${id}`));
}
