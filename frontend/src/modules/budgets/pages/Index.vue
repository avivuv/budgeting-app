<script setup lang="ts">
import { computed, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import {
    ChevronLeft,
    ChevronRight,
    Copy,
    Pencil,
    Plus,
    Trash2,
} from '@lucide/vue';
import { toast } from 'vue-sonner';
import { ApiError } from '@/core/api';
import { Button } from '@/core/components/ui/button';
import { Card, CardContent } from '@/core/components/ui/card';
import { Skeleton } from '@/core/components/ui/skeleton';
import { formatPercent } from '@/core/lib/money';
import { useBudgets, useCopyBudgets, useDeleteBudget } from '../api';
import type { Budget } from '../api';
import BudgetFormDialog from '../components/BudgetFormDialog.vue';
import BudgetProgress from '../components/BudgetProgress.vue';
import { STATUS_TONE, barWidth, deleteConfirmText } from '../constants';

/*
 * Budget page (M4): the period's budgets with realisation, the totals and,
 * for owner/admin (`meta.can_manage`, BR-B09), set / copy / delete. The
 * period lives in the URL (?period=2026-10, docs/15 §5).
 */
const route = useRoute();
const router = useRouter();

const periodKey = computed(() =>
    typeof route.query.period === 'string' ? route.query.period : null,
);

const { data, isPending, isError, error } = useBudgets(periodKey);
const copy = useCopyBudgets();
const remove = useDeleteBudget();

const canManage = computed(() => data.value?.canManage ?? false);
const totalTone = computed(() =>
    data.value ? STATUS_TONE[data.value.totals.status] : STATUS_TONE.safe,
);

/** 422 on a bad or too-far period (BR-F08): the server message is shown. */
const loadError = computed(() =>
    error.value instanceof ApiError && error.value.status === 422
        ? error.value.message
        : 'Budget tidak bisa dimuat. Coba muat ulang halaman.',
);

function goTo(key: string | null): void {
    if (key) {
        void router.replace({ query: { period: key } });
    }
}

const dialogOpen = ref(false);
const editing = ref<Budget | null>(null);

function openCreate(): void {
    editing.value = null;
    dialogOpen.value = true;
}

function openEdit(budget: Budget): void {
    editing.value = budget;
    dialogOpen.value = true;
}

async function copyPrevious(): Promise<void> {
    if (!data.value) {
        return;
    }

    try {
        const result = await copy.mutateAsync(data.value.period.key);

        if (result.copied > 0) {
            toast.success(result.message);
        } else {
            toast.info(result.message);
        }
    } catch (failure) {
        if (failure instanceof ApiError && failure.status === 422) {
            toast.error(failure.message);
        }
    }
}

async function confirmDelete(budget: Budget): Promise<void> {
    if (!window.confirm(deleteConfirmText(budget.category.name))) {
        return;
    }

    try {
        await remove.mutateAsync(budget.id);
        toast.success('Budget dihapus.');
    } catch {
        // 403/404/429 already surface through the global API notice.
    }
}
</script>

<template>
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="space-y-0.5">
            <h2 class="text-xl font-semibold tracking-tight">Budget</h2>
            <p class="text-sm text-muted-foreground">
                Batas pengeluaran per kategori. Peringatan dikirim saat mencapai
                80% dan 100%.
            </p>
        </div>
        <div v-if="canManage" class="flex gap-2">
            <Button
                variant="outline"
                :disabled="copy.isPending.value"
                @click="copyPrevious"
            >
                <Copy class="size-4" /> Salin periode lalu
            </Button>
            <Button @click="openCreate">
                <Plus class="size-4" /> Tambah
            </Button>
        </div>
    </div>

    <Skeleton v-if="isPending" class="h-28 rounded-2xl" />

    <div v-else-if="isError || !data" class="flex flex-col items-start gap-2">
        <p class="text-sm text-destructive" data-test="budget-error">
            {{ loadError }}
        </p>
        <Button
            variant="outline"
            size="sm"
            @click="router.replace({ query: {} })"
        >
            Ke periode berjalan
        </Button>
    </div>

    <template v-else>
        <div class="flex items-center gap-1">
            <Button
                variant="ghost"
                size="icon"
                class="size-11"
                aria-label="Periode sebelumnya"
                @click="goTo(data.period.previous_key)"
            >
                <ChevronLeft class="size-5" />
            </Button>
            <div class="min-w-36 text-center">
                <p class="font-semibold" data-test="budget-period">
                    {{ data.period.label }}
                </p>
                <p class="text-xs text-muted-foreground">
                    {{ data.period.range }}
                </p>
            </div>
            <Button
                variant="ghost"
                size="icon"
                class="size-11"
                aria-label="Periode berikutnya"
                :disabled="!data.period.next_key"
                @click="goTo(data.period.next_key)"
            >
                <ChevronRight class="size-5" />
            </Button>
        </div>

        <template v-if="data.budgets.length">
            <Card class="rounded-2xl">
                <CardContent class="flex flex-col gap-3">
                    <div
                        class="flex flex-wrap items-baseline justify-between gap-2"
                    >
                        <p class="text-sm text-muted-foreground">
                            Total terpakai
                        </p>
                        <p
                            class="text-sm tabular-nums"
                            data-test="budget-totals"
                        >
                            <span class="text-lg font-bold">{{
                                data.totals.spent_formatted
                            }}</span>
                            / {{ data.totals.amount_formatted }} ·
                            {{ formatPercent(data.totals.percentage) }}
                        </p>
                    </div>
                    <div class="h-2 overflow-hidden rounded-full bg-muted">
                        <div
                            class="h-full rounded-full"
                            :class="totalTone.bar"
                            :style="{
                                width: `${barWidth(data.totals.percentage)}%`,
                            }"
                        />
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Sisa {{ data.totals.remaining_formatted }}
                        <template v-if="data.totals.daily_allowance > 0">
                            · boleh dipakai
                            {{ data.totals.daily_allowance_formatted }} per hari
                            sampai akhir periode
                        </template>
                    </p>
                </CardContent>
            </Card>

            <Card class="gap-0 rounded-2xl py-0">
                <CardContent class="divide-y px-0">
                    <div
                        v-for="budget in data.budgets"
                        :key="budget.id"
                        class="flex items-center gap-3 px-4 py-4 md:px-6"
                    >
                        <BudgetProgress
                            :budget="budget"
                            detailed
                            class="flex-1"
                        />
                        <div v-if="canManage" class="flex shrink-0 gap-1">
                            <Button
                                variant="ghost"
                                size="icon"
                                class="size-9"
                                :aria-label="`Ubah budget ${budget.category.name}`"
                                @click="openEdit(budget)"
                            >
                                <Pencil class="size-4" />
                            </Button>
                            <Button
                                variant="ghost"
                                size="icon"
                                class="size-9 text-muted-foreground hover:text-destructive"
                                :aria-label="`Hapus budget ${budget.category.name}`"
                                @click="confirmDelete(budget)"
                            >
                                <Trash2 class="size-4" />
                            </Button>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </template>

        <div
            v-else
            class="rounded-2xl border border-dashed p-10 text-center"
            data-test="budget-empty"
        >
            <p class="font-medium">
                Belum ada budget untuk {{ data.period.label }}
            </p>
            <p class="mt-1 text-sm text-muted-foreground">
                Tentukan batas, misalnya Makanan Rp 2 jt per bulan.
            </p>
        </div>

        <BudgetFormDialog
            v-model:open="dialogOpen"
            :budget="editing"
            :available="data.availableCategories"
            :period="data.period"
        />
    </template>
</template>
