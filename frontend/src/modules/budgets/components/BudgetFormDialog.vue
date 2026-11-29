<script setup lang="ts">
import { computed, watch } from 'vue';
import { toast } from 'vue-sonner';
import { useApiForm } from '@/core/api';
import InputError from '@/core/components/form/InputError.vue';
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
import { useSetBudget } from '../api';
import type { AvailableCategory, Budget, BudgetPeriod } from '../api';
import { categoryOptions, rowError } from '../constants';

/*
 * Set a budget: a new category, or a new amount for an existing one (one
 * budget per category and period, BR-F01). The amount is sent as typed
 * ("800rb", "1,5jt"); the server parses it (BR-A03).
 */
const props = defineProps<{
    budget: Budget | null;
    available: AvailableCategory[];
    period: BudgetPeriod;
}>();

const open = defineModel<boolean>('open', { required: true });

const save = useSetBudget();

const form = useApiForm({
    category_id: null as number | null,
    amount: '',
});

const options = computed(() => categoryOptions(props.available));

// The dialog is reused: fill it from the chosen budget on every open.
watch(open, (isOpen) => {
    if (!isOpen) {
        return;
    }

    form.clearErrors();
    form.values.category_id = props.budget?.category.id ?? null;
    form.values.amount = props.budget ? String(props.budget.amount) : '';
});

const categoryError = computed(
    () =>
        rowError(form.errors.value, 'category_id') ??
        form.errors.value.budgets ??
        form.errors.value.period,
);

const amountError = computed(() => rowError(form.errors.value, 'amount'));

async function submit(): Promise<void> {
    const result = await form.submit((values) =>
        save.mutateAsync({
            period: props.period.key,
            category_id: values.category_id,
            amount: values.amount,
        }),
    );

    if (result === undefined) {
        return;
    }

    toast.success('Budget disimpan.');
    open.value = false;
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>
                    {{
                        budget
                            ? `Ubah budget ${budget.category.name}`
                            : 'Tambah budget'
                    }}
                </DialogTitle>
                <DialogDescription>
                    Batas pengeluaran untuk periode {{ period.label }}. Budget
                    kategori induk ikut menghitung sub-kategorinya.
                </DialogDescription>
            </DialogHeader>

            <form class="grid gap-4" @submit.prevent="submit">
                <div v-if="!budget" class="grid gap-2">
                    <Label for="budget-category">Kategori</Label>
                    <SearchableSelect
                        id="budget-category"
                        v-model="form.values.category_id"
                        :options="options"
                        placeholder="Cari kategori pengeluaran…"
                        empty-text="Semua kategori sudah punya budget"
                    />
                    <InputError :message="categoryError" />
                </div>
                <InputError v-else :message="categoryError" />

                <div class="grid gap-2">
                    <Label for="budget-amount">Nominal budget</Label>
                    <Input
                        id="budget-amount"
                        v-model="form.values.amount"
                        name="amount"
                        inputmode="text"
                        placeholder="Contoh: 800rb atau 1,5jt"
                        class="h-11 text-lg font-semibold tabular-nums"
                    />
                    <InputError :message="amountError" />
                </div>

                <InputError :message="form.errors.value.general" />

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="open = false"
                    >
                        Batal
                    </Button>
                    <Button type="submit" :disabled="form.processing.value">
                        <Spinner v-if="form.processing.value" />
                        Simpan
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
