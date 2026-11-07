<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useInfiniteScroll, useMediaQuery } from '@vueuse/core';
import { toast } from 'vue-sonner';
import { ChevronLeft, ChevronRight, Plus, ScanLine } from '@lucide/vue';
import { ApiError } from '@/core/api';
import NativeSelect from '@/core/components/form/NativeSelect.vue';
import { Button } from '@/core/components/ui/button';
import { Skeleton } from '@/core/components/ui/skeleton';
import { Spinner } from '@/core/components/ui/spinner';
import { useSession } from '@/core/stores/session';
import {
    useBulkTransactions,
    useDeleteTransaction,
    useTransactionPages,
    useTransactions,
} from '../api';
import type { BulkResult } from '../api';
import type { Transaction } from '../api';
import TransactionBulkBar from '../components/TransactionBulkBar.vue';
import TransactionDayList from '../components/TransactionDayList.vue';
import TransactionFilterBar from '../components/TransactionFilterBar.vue';
import TransactionFilterSheet from '../components/TransactionFilterSheet.vue';
import TransactionTable from '../components/TransactionTable.vue';
import { useTransactionFilters } from '../useTransactionFilters';

/*
 * Transaction list (M4): desktop = table with server paging and bulk actions,
 * phones = date cards that load the next page while scrolling (docs/15 §7).
 * Totals and daily subtotals come from the server for the whole filter
 * (INV-06); rows carry `can_edit` from the backend (BR-B09).
 */
const router = useRouter();
const route = useRoute();
const session = useSession();
const desktop = useMediaQuery('(min-width: 1024px)');

const {
    filters,
    search,
    apply,
    applySearch,
    reset,
    isFiltered,
    advancedCount,
} = useTransactionFilters();

const list = useTransactions(filters);
const pages = useTransactionPages(filters);
const bulk = useBulkTransactions();
const remove = useDeleteTransaction();

const sheetOpen = ref(false);
const selected = ref<number[]>([]);

const canWrite = computed(() => session.can('write'));

const rows = computed<Transaction[]>(() =>
    desktop.value
        ? (list.data.value?.data ?? [])
        : (pages.data.value?.pages.flatMap((page) => page.data) ?? []),
);
const meta = computed(() =>
    desktop.value ? list.data.value?.meta : pages.data.value?.pages[0]?.meta,
);
const daily = computed(
    () =>
        pages.data.value?.pages.reduce(
            (all, page) => ({ ...all, ...page.meta.daily }),
            {},
        ) ?? {},
);
const pending = computed(() =>
    desktop.value ? list.isPending.value : pages.isPending.value,
);
const failed = computed(() =>
    desktop.value ? list.isError.value : pages.isError.value,
);

// The old receipt page lands here with ?toast=… after booking a receipt.
// Shown after mount, so the toaster already exists in the layout.
onMounted(() => {
    const message = route.query.toast;

    if (typeof message !== 'string' || message === '') {
        return;
    }

    toast.success(message);
    const { toast: _toast, ...query } = route.query;
    void router.replace({ query });
});

// A new filter is a new selection context.
watch(
    filters,
    () => {
        selected.value = [];
    },
    { deep: true },
);

watch(desktop, () => {
    selected.value = [];
});

async function runBulk(input: {
    action: 'delete' | 'category';
    ids: number[];
    category_id?: number;
}): Promise<void> {
    try {
        const response = (await bulk.mutateAsync(input)) as BulkResult;
        toast.success(response.message);
        selected.value = [];
    } catch (caught) {
        notify(caught);
    }
}

async function deleteOne(item: Transaction): Promise<void> {
    if (!window.confirm(`Hapus transaksi ${item.amount_formatted}?`)) {
        return;
    }

    try {
        await remove.mutateAsync(item.id);
        toast.success('Transaksi dihapus.');
    } catch (caught) {
        notify(caught);
    }
}

function deleteSelected(): void {
    if (window.confirm(`Hapus ${selected.value.length} transaksi?`)) {
        void runBulk({ action: 'delete', ids: selected.value });
    }
}

/** A 422 (e.g. a transfer in a bulk category change) carries the message. */
function notify(caught: unknown): void {
    if (caught instanceof ApiError && caught.status === 422) {
        toast.error(caught.message);
    }
}

function goToPage(page: number): void {
    apply({ per_page: filters.value.per_page });
    void router.replace({
        query: { ...router.currentRoute.value.query, page: String(page) },
    });
}

const sentinel = ref<HTMLElement | null>(null);

function loadMore(): void {
    if (pages.hasNextPage.value && !pages.isFetchingNextPage.value) {
        void pages.fetchNextPage();
    }
}

// Phones: the next page follows the bottom of the list (docs/15 §7).
useInfiniteScroll(sentinel, loadMore, { distance: 400 });

function openCreate(): void {
    void router.push({ name: 'transactions.create' });
}

function openEdit(item: Transaction): void {
    void router.push({ name: 'transactions.edit', params: { id: item.id } });
}
</script>

<template>
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="space-y-0.5">
            <h2 class="text-xl font-semibold tracking-tight">Transaksi</h2>
            <p class="text-sm text-muted-foreground">
                {{ meta?.total ?? 0 }} transaksi{{
                    isFiltered ? ' sesuai filter' : ''
                }}
            </p>
        </div>
        <div v-if="canWrite" class="flex gap-2">
            <!-- Receipts still live on the old page (M4 continues there). -->
            <Button variant="outline" as-child>
                <RouterLink :to="{ name: 'receipts.index' }">
                    <ScanLine class="size-4" />
                    Scan struk
                </RouterLink>
            </Button>
            <Button class="hidden md:inline-flex" @click="openCreate">
                <Plus class="size-4" />
                Tambah transaksi
            </Button>
        </div>
    </div>

    <TransactionFilterBar
        v-model:search="search"
        :filters="filters"
        :advanced-count="advancedCount"
        :is-filtered="isFiltered"
        @apply="apply"
        @search="applySearch"
        @reset="reset"
        @open-sheet="sheetOpen = true"
    />

    <dl
        class="grid grid-cols-3 gap-2 rounded-2xl border bg-muted/40 p-3 text-center text-xs sm:text-sm"
        aria-label="Total sesuai filter"
    >
        <div>
            <dt class="text-muted-foreground">Pemasukan</dt>
            <dd
                class="font-semibold text-income tabular-nums"
                data-test="total-income"
            >
                +{{ meta?.totals.income_formatted ?? 'Rp 0' }}
            </dd>
        </div>
        <div>
            <dt class="text-muted-foreground">Pengeluaran</dt>
            <dd
                class="font-semibold text-expense tabular-nums"
                data-test="total-expense"
            >
                −{{ meta?.totals.expense_formatted ?? 'Rp 0' }}
            </dd>
        </div>
        <div>
            <dt class="text-muted-foreground">Selisih</dt>
            <dd class="font-semibold tabular-nums">
                {{ meta?.totals.net_formatted ?? 'Rp 0' }}
            </dd>
        </div>
    </dl>

    <div
        v-if="pending"
        class="flex flex-col gap-2"
        aria-busy="true"
        aria-label="Memuat transaksi"
    >
        <Skeleton v-for="i in 5" :key="i" class="h-16 rounded-2xl" />
    </div>

    <p v-else-if="failed" class="text-sm text-destructive">
        Transaksi tidak bisa dimuat. Coba muat ulang halaman.
    </p>

    <div
        v-else-if="rows.length === 0"
        class="rounded-2xl border border-dashed p-10 text-center"
    >
        <template v-if="isFiltered">
            <p class="font-medium">Tidak ada transaksi yang cocok</p>
            <Button variant="link" @click="reset">Hapus filter</Button>
        </template>
        <template v-else>
            <p class="font-medium">Belum ada transaksi</p>
            <p class="mt-1 text-sm text-muted-foreground">
                Catat pengeluaran pertama, misalnya "bensin 50rb".
            </p>
            <Button v-if="canWrite" class="mt-4" @click="openCreate">
                Tambah transaksi
            </Button>
        </template>
    </div>

    <template v-else-if="desktop">
        <TransactionBulkBar
            v-if="selected.length"
            :count="selected.length"
            :processing="bulk.isPending.value"
            @change-category="
                (categoryId) =>
                    runBulk({
                        action: 'category',
                        ids: selected,
                        category_id: categoryId,
                    })
            "
            @delete="deleteSelected"
            @clear="selected = []"
        />

        <TransactionTable
            v-model:selected="selected"
            :items="rows"
            :sort="filters.sort ?? '-date'"
            :processing="bulk.isPending.value || remove.isPending.value"
            @sort="(sort) => apply({ sort: sort as never })"
            @edit="openEdit"
            @delete="deleteOne"
        />

        <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
            <div class="flex items-center gap-2 text-muted-foreground">
                <span>Per halaman</span>
                <NativeSelect
                    :model-value="String(filters.per_page ?? 20)"
                    class="w-20"
                    aria-label="Jumlah per halaman"
                    @update:model-value="
                        (value) => apply({ per_page: Number(value) })
                    "
                >
                    <option
                        v-for="n in [10, 20, 50, 100]"
                        :key="n"
                        :value="String(n)"
                    >
                        {{ n }}
                    </option>
                </NativeSelect>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-muted-foreground">
                    Halaman {{ meta?.current_page ?? 1 }} dari
                    {{ meta?.last_page ?? 1 }}
                </span>
                <Button
                    variant="outline"
                    size="icon"
                    :disabled="(meta?.current_page ?? 1) <= 1"
                    aria-label="Halaman sebelumnya"
                    @click="goToPage((meta?.current_page ?? 1) - 1)"
                >
                    <ChevronLeft class="size-4" />
                </Button>
                <Button
                    variant="outline"
                    size="icon"
                    :disabled="
                        (meta?.current_page ?? 1) >= (meta?.last_page ?? 1)
                    "
                    aria-label="Halaman berikutnya"
                    @click="goToPage((meta?.current_page ?? 1) + 1)"
                >
                    <ChevronRight class="size-4" />
                </Button>
            </div>
        </div>
    </template>

    <template v-else>
        <TransactionDayList :items="rows" :daily="daily" />
        <div ref="sentinel" class="flex justify-center py-4">
            <Spinner v-if="pages.isFetchingNextPage.value" />
        </div>
    </template>

    <TransactionFilterSheet
        v-model:open="sheetOpen"
        :filters="filters"
        @apply="apply"
    />
</template>
