<script setup lang="ts">
import { computed, watch } from 'vue';
import { toast } from 'vue-sonner';
import { useApiForm } from '@/core/api';
import InputError from '@/core/components/form/InputError.vue';
import NativeSelect from '@/core/components/form/NativeSelect.vue';
import SearchableSelect from '@/core/components/form/SearchableSelect.vue';
import { Button } from '@/core/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/core/components/ui/dialog';
import { Input } from '@/core/components/ui/input';
import { Label } from '@/core/components/ui/label';
import { Spinner } from '@/core/components/ui/spinner';
import {
    categoryOptions as toCategoryOptions,
    useCategories,
} from '@/modules/categories';
import { useWallets } from '@/modules/wallets';
import { useSaveRecurringRule } from '../api';
import type {
    RecurringFrequency,
    RecurringRule,
    RecurringRuleInput,
} from '../api';

const props = defineProps<{
    rule: RecurringRule | null;
    frequencies: Array<{ value: RecurringFrequency; label: string }>;
}>();

const open = defineModel<boolean>('open', { required: true });

const walletsQuery = useWallets();
const categoriesQuery = useCategories();
const save = useSaveRecurringRule();

const todayString = (): string => new Date().toISOString().slice(0, 10);

const form = useApiForm<RecurringRuleInput>({
    type: 'expense',
    amount: '',
    wallet_id: null,
    category_id: null,
    note: '',
    frequency: 'monthly',
    interval: 1,
    day_of_month: '',
    next_run_at: todayString(),
    end_at: '',
    auto_create: true,
    remind_days_before: 0,
});

watch(open, (isOpen) => {
    if (isOpen) {
        form.clearErrors();
        form.values.type = props.rule?.type ?? 'expense';
        form.values.amount = props.rule ? String(props.rule.amount) : '';
        form.values.wallet_id = props.rule?.wallet_id ?? null;
        form.values.category_id = props.rule?.category_id ?? null;
        form.values.note = props.rule?.note ?? '';
        form.values.frequency = props.rule?.frequency ?? 'monthly';
        form.values.interval = props.rule?.interval ?? 1;
        form.values.day_of_month =
            props.rule?.day_of_month !== null &&
            props.rule?.day_of_month !== undefined
                ? String(props.rule.day_of_month)
                : '';
        form.values.next_run_at = props.rule?.next_run_at ?? todayString();
        form.values.end_at = props.rule?.end_at ?? '';
        form.values.auto_create = props.rule?.auto_create ?? true;
        form.values.remind_days_before = props.rule?.remind_days_before ?? 0;
    }
});

const walletOptions = computed(() =>
    (walletsQuery.data.value?.wallets ?? [])
        .filter((w) => !w.is_archived || w.id === props.rule?.wallet_id)
        .map((w) => ({ value: w.id, label: w.name })),
);

const categoryOptions = computed(() =>
    toCategoryOptions(categoriesQuery.data.value?.[form.values.type] ?? []),
);

const showDayOfMonth = computed(
    () =>
        form.values.frequency === 'monthly' ||
        form.values.frequency === 'yearly',
);

async function submit(): Promise<void> {
    const saved = await form.submit((values) =>
        save.mutateAsync({ id: props.rule?.id, input: { ...values } }),
    );

    if (saved) {
        toast.success(
            props.rule
                ? 'Aturan berulang diperbarui.'
                : 'Aturan berulang ditambahkan.',
        );
        open.value = false;
    }
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>
                    {{
                        rule
                            ? 'Ubah transaksi berulang'
                            : 'Tambah transaksi berulang'
                    }}
                </DialogTitle>
                <DialogDescription>
                    Atur gaji, tagihan, atau cicilan rutin yang dicatat otomatis
                    atau diingatkan.
                </DialogDescription>
            </DialogHeader>

            <form class="flex flex-col gap-4" @submit.prevent="submit">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="flex flex-col gap-1.5">
                        <Label for="rec-type">Jenis</Label>
                        <NativeSelect
                            id="rec-type"
                            v-model="form.values.type"
                            :options="[
                                { value: 'expense', label: 'Pengeluaran' },
                                { value: 'income', label: 'Pemasukan' },
                            ]"
                            @change="form.values.category_id = null"
                        />
                        <InputError :message="form.errors.value.type" />
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <Label for="rec-amount">Nominal</Label>
                        <Input
                            id="rec-amount"
                            v-model="form.values.amount"
                            placeholder="Contoh: 500rb"
                            required
                        />
                        <InputError :message="form.errors.value.amount" />
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="flex flex-col gap-1.5">
                        <Label>Dompet</Label>
                        <SearchableSelect
                            v-model="form.values.wallet_id"
                            :options="walletOptions"
                            placeholder="Pilih dompet"
                        />
                        <InputError :message="form.errors.value.wallet_id" />
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <Label>Kategori</Label>
                        <SearchableSelect
                            v-model="form.values.category_id"
                            :options="categoryOptions"
                            placeholder="Pilih kategori"
                        />
                        <InputError :message="form.errors.value.category_id" />
                    </div>
                </div>

                <div class="flex flex-col gap-1.5">
                    <Label for="rec-note">Catatan</Label>
                    <Input
                        id="rec-note"
                        v-model="form.values.note"
                        placeholder="Mis. Tagihan Internet, Gaji Bulanan"
                    />
                    <InputError :message="form.errors.value.note" />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="flex flex-col gap-1.5">
                        <Label for="rec-freq">Frekuensi</Label>
                        <NativeSelect
                            id="rec-freq"
                            v-model="form.values.frequency"
                            :options="frequencies"
                        />
                        <InputError :message="form.errors.value.frequency" />
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <Label for="rec-interval">Setiap</Label>
                        <Input
                            id="rec-interval"
                            v-model.number="form.values.interval"
                            type="number"
                            min="1"
                            max="365"
                        />
                        <InputError :message="form.errors.value.interval" />
                    </div>

                    <div v-if="showDayOfMonth" class="flex flex-col gap-1.5">
                        <Label for="rec-dom">Tanggal (1-31)</Label>
                        <Input
                            id="rec-dom"
                            v-model="form.values.day_of_month"
                            type="number"
                            min="1"
                            max="31"
                            placeholder="Otomatis"
                        />
                        <InputError :message="form.errors.value.day_of_month" />
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="flex flex-col gap-1.5">
                        <Label for="rec-next">Jatuh tempo berikutnya</Label>
                        <Input
                            id="rec-next"
                            v-model="form.values.next_run_at"
                            type="date"
                            required
                        />
                        <InputError :message="form.errors.value.next_run_at" />
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <Label for="rec-end">Berakhir pada (opsional)</Label>
                        <Input
                            id="rec-end"
                            v-model="form.values.end_at"
                            type="date"
                        />
                        <InputError :message="form.errors.value.end_at" />
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="flex flex-col gap-1.5">
                        <Label for="rec-remind">Ingatkan H-berapa</Label>
                        <Input
                            id="rec-remind"
                            v-model.number="form.values.remind_days_before"
                            type="number"
                            min="0"
                            max="30"
                        />
                        <InputError
                            :message="form.errors.value.remind_days_before"
                        />
                    </div>

                    <label
                        class="flex cursor-pointer items-center gap-2 self-end rounded-lg border px-3 py-2 text-sm"
                    >
                        <input
                            v-model="form.values.auto_create"
                            type="checkbox"
                            class="accent-primary size-4"
                        />
                        <span>Catat transaksi otomatis</span>
                    </label>
                </div>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="open = false"
                    >
                        Batal
                    </Button>
                    <Button type="submit" :disabled="form.processing.value">
                        <Spinner
                            v-if="form.processing.value"
                            class="mr-1 size-4"
                        />
                        Simpan
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
