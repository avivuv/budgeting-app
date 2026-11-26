<script setup lang="ts">
import { computed, ref } from 'vue';
import { Plus } from '@lucide/vue';
import { toast } from 'vue-sonner';
import { ApiError } from '@/core/api';
import { Button } from '@/core/components/ui/button';
import { Card, CardContent } from '@/core/components/ui/card';
import { Skeleton } from '@/core/components/ui/skeleton';
import { useSession } from '@/core/stores/session';
import { useArchiveWallet, useDeleteWallet, useWallets } from '../api';
import type { Wallet } from '../api';
import WalletCard from '../components/WalletCard.vue';
import WalletFormDialog from '../components/WalletFormDialog.vue';
import { deleteConfirmText } from '../constants';

/*
 * Wallets page (M4): the list with server balances, the total of active
 * wallets (BR-C02) and manage actions for owner/admin (BR-B09).
 */
const session = useSession();
const { data, isPending, isError } = useWallets();
const archive = useArchiveWallet();
const remove = useDeleteWallet();

const canManage = computed(() => session.can('manage'));

const active = computed(
    () => data.value?.wallets.filter((wallet) => !wallet.is_archived) ?? [],
);
const archived = computed(
    () => data.value?.wallets.filter((wallet) => wallet.is_archived) ?? [],
);

const dialogOpen = ref(false);
const editing = ref<Wallet | null>(null);

function openCreate(): void {
    editing.value = null;
    dialogOpen.value = true;
}

function openEdit(wallet: Wallet): void {
    editing.value = wallet;
    dialogOpen.value = true;
}

async function setArchived(
    wallet: Wallet,
    archivedValue: boolean,
): Promise<void> {
    try {
        await archive.mutateAsync({ id: wallet.id, archived: archivedValue });
        toast.success(
            archivedValue ? 'Dompet diarsipkan.' : 'Dompet diaktifkan kembali.',
        );
    } catch {
        // 403/429 already surface through the global API notice.
    }
}

async function confirmDelete(wallet: Wallet): Promise<void> {
    if (!window.confirm(deleteConfirmText(wallet.name))) {
        return;
    }

    try {
        await remove.mutateAsync(wallet.id);
        toast.success('Dompet dihapus.');
    } catch (error) {
        // BR-C05 (a wallet with transactions) is a 422, which the client keeps
        // quiet for forms; here there is no form, so the message is shown.
        if (error instanceof ApiError && error.status === 422) {
            toast.error(error.message);
        }
    }
}
</script>

<template>
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="space-y-0.5">
            <h2 class="text-xl font-semibold tracking-tight">Dompet</h2>
            <p class="text-sm text-muted-foreground">
                Saldo dihitung otomatis dari saldo awal dan semua transaksi.
            </p>
        </div>
        <Button v-if="canManage" @click="openCreate">
            <Plus class="size-4" />
            Tambah dompet
        </Button>
    </div>

    <Skeleton v-if="isPending" class="h-28 rounded-2xl" />

    <p v-else-if="isError" class="text-sm text-destructive">
        Dompet tidak bisa dimuat. Coba muat ulang halaman.
    </p>

    <template v-else>
        <Card
            class="border-0 bg-gradient-to-br from-primary to-primary-hover text-primary-foreground"
        >
            <CardContent class="py-2">
                <p class="text-sm opacity-90">Total saldo</p>
                <p
                    class="text-3xl font-bold tabular-nums"
                    data-test="total-balance"
                >
                    {{ data?.totalBalanceFormatted }}
                </p>
                <p class="mt-1 text-xs opacity-80">
                    {{ active.length }} dompet aktif · kartu kredit dihitung
                    sebagai minus
                </p>
            </CardContent>
        </Card>

        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            <WalletCard
                v-for="wallet in active"
                :key="wallet.id"
                :wallet="wallet"
                :can-manage="canManage"
                @edit="openEdit"
                @archive="setArchived"
                @remove="confirmDelete"
            />
        </div>

        <p
            v-if="active.length === 0"
            class="rounded-lg border border-dashed p-8 text-center text-sm text-muted-foreground"
        >
            Belum ada dompet aktif.
        </p>

        <section
            v-if="archived.length"
            class="flex flex-col gap-3"
            aria-label="Diarsipkan"
        >
            <h3 class="text-sm font-semibold text-muted-foreground">
                Diarsipkan
            </h3>
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                <WalletCard
                    v-for="wallet in archived"
                    :key="wallet.id"
                    :wallet="wallet"
                    :can-manage="canManage"
                    @archive="setArchived"
                />
            </div>
        </section>
    </template>

    <WalletFormDialog
        v-if="data"
        v-model:open="dialogOpen"
        :wallet="editing"
        :wallet-types="data.walletTypes"
    />
</template>
