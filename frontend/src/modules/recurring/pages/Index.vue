<script setup lang="ts">
import {
    CheckCircle2,
    Pause,
    Pencil,
    Play,
    Plus,
    Repeat,
    Trash2,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import { toastError } from '@/core/api';
import ConfirmDialog from '@/core/components/common/ConfirmDialog.vue';
import PageHeading from '@/core/components/common/PageHeading.vue';
import { Badge } from '@/core/components/ui/badge';
import { Button } from '@/core/components/ui/button';
import { Card, CardContent } from '@/core/components/ui/card';
import { Skeleton } from '@/core/components/ui/skeleton';
import {
    useDeleteRecurringRule,
    usePayRecurringRule,
    useRecurringRules,
    useToggleRecurringRule,
} from '../api';
import type { RecurringFrequency, RecurringRule } from '../api';
import RecurringFormDialog from '../components/RecurringFormDialog.vue';

const query = useRecurringRules();
const toggle = useToggleRecurringRule();
const pay = usePayRecurringRule();
const remove = useDeleteRecurringRule();

const list = computed(() => query.data.value?.data ?? []);
const canCreate = computed(() => query.data.value?.meta.can_create ?? false);
const frequencies = computed<
    Array<{ value: RecurringFrequency; label: string }>
>(
    () =>
        query.data.value?.meta.frequencies ?? [
            { value: 'daily', label: 'Harian' },
            { value: 'weekly', label: 'Mingguan' },
            { value: 'monthly', label: 'Bulanan' },
            { value: 'yearly', label: 'Tahunan' },
        ],
);

const formOpen = ref(false);
const confirmOpen = ref(false);
const selected = ref<RecurringRule | null>(null);

function openForm(rule: RecurringRule | null): void {
    selected.value = rule;
    formOpen.value = true;
}

function askDelete(rule: RecurringRule): void {
    selected.value = rule;
    confirmOpen.value = true;
}

async function onToggle(rule: RecurringRule): Promise<void> {
    try {
        const res = await toggle.mutateAsync(rule.id);
        toast.success(res.message);
    } catch (error) {
        toastError(error);
    }
}

async function onPay(rule: RecurringRule): Promise<void> {
    try {
        const res = await pay.mutateAsync(rule.id);
        toast.success(res.message);
    } catch (error) {
        toastError(error);
    }
}

async function destroy(): Promise<void> {
    const rule = selected.value;
    if (!rule) {
        return;
    }
    try {
        await remove.mutateAsync(rule.id);
        toast.success('Aturan berulang dihapus.');
    } catch (error) {
        toastError(error);
    } finally {
        confirmOpen.value = false;
    }
}
</script>

<template>
    <div class="mx-auto flex w-full max-w-3xl flex-col gap-4">
        <PageHeading
            title="Transaksi berulang"
            description="Kelola gaji, tagihan rutin, dan pengingat jatuh tempo keluarga."
        >
            <template v-if="canCreate" #actions>
                <Button @click="openForm(null)">
                    <Plus class="size-4" /> Tambah aturan
                </Button>
            </template>
        </PageHeading>

        <Skeleton v-if="query.isPending.value" class="h-40 rounded-2xl" />

        <div
            v-else-if="list.length === 0"
            class="flex flex-col items-center gap-3 rounded-2xl border border-dashed p-10 text-center"
        >
            <Repeat class="text-muted-foreground size-8" />
            <p class="text-muted-foreground text-sm">
                Belum ada transaksi berulang atau pengingat tagihan.
            </p>
            <Button v-if="canCreate" variant="outline" @click="openForm(null)">
                <Plus class="size-4" /> Buat aturan pertama
            </Button>
        </div>

        <div v-else class="flex flex-col gap-3">
            <Card v-for="rule in list" :key="rule.id">
                <CardContent
                    class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="flex flex-col gap-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-medium">
                                {{ rule.note || rule.category_name }}
                            </span>
                            <Badge
                                :variant="
                                    rule.is_active ? 'default' : 'secondary'
                                "
                            >
                                {{ rule.is_active ? 'Aktif' : 'Dijeda' }}
                            </Badge>
                            <Badge v-if="!rule.auto_create" variant="outline">
                                Pengingat
                            </Badge>
                            <Badge v-if="rule.is_due" variant="destructive">
                                Jatuh tempo
                            </Badge>
                        </div>

                        <p class="text-muted-foreground text-sm">
                            {{ rule.category_name }} · {{ rule.wallet_name }} ·
                            {{ rule.frequency_label }}
                            <template v-if="rule.interval > 1">
                                (setiap {{ rule.interval }})
                            </template>
                        </p>

                        <p class="text-muted-foreground text-xs">
                            Berikutnya: {{ rule.next_run_at_formatted }}
                            <template v-if="rule.end_at_formatted">
                                · Berakhir: {{ rule.end_at_formatted }}
                            </template>
                            · Oleh {{ rule.creator_name }}
                        </p>

                        <p
                            v-if="rule.paused_reason"
                            class="text-destructive text-xs"
                        >
                            {{ rule.paused_reason }}
                        </p>
                    </div>

                    <div
                        class="flex flex-wrap items-center justify-between gap-2 sm:flex-col sm:items-end"
                    >
                        <span
                            class="text-base font-semibold tabular-nums"
                            :class="
                                rule.type === 'income'
                                    ? 'text-emerald-600 dark:text-emerald-400'
                                    : ''
                            "
                        >
                            {{ rule.type === 'income' ? '+' : '-'
                            }}{{ rule.amount_formatted }}
                        </span>

                        <div
                            v-if="rule.can_edit"
                            class="flex items-center gap-1"
                        >
                            <Button
                                v-if="rule.is_active && !rule.auto_create"
                                size="sm"
                                variant="secondary"
                                :disabled="pay.isPending.value"
                                @click="onPay(rule)"
                            >
                                <CheckCircle2 class="size-3.5" /> Sudah dibayar
                            </Button>

                            <Button
                                size="icon"
                                variant="ghost"
                                :title="rule.is_active ? 'Jeda' : 'Aktifkan'"
                                @click="onToggle(rule)"
                            >
                                <Pause v-if="rule.is_active" class="size-4" />
                                <Play v-else class="size-4" />
                            </Button>

                            <Button
                                size="icon"
                                variant="ghost"
                                title="Ubah"
                                @click="openForm(rule)"
                            >
                                <Pencil class="size-4" />
                            </Button>

                            <Button
                                size="icon"
                                variant="ghost"
                                title="Hapus"
                                @click="askDelete(rule)"
                            >
                                <Trash2 class="text-destructive size-4" />
                            </Button>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>

        <RecurringFormDialog
            v-model:open="formOpen"
            :rule="selected"
            :frequencies="frequencies"
        />

        <ConfirmDialog
            v-model:open="confirmOpen"
            title="Hapus aturan berulang?"
            description="Transaksi yang sudah tercatat sebelumnya tidak akan ikut terhapus."
            confirm-label="Hapus"
            variant="destructive"
            @confirm="destroy"
        />
    </div>
</template>
