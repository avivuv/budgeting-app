<script setup lang="ts">
import { CircleAlert, Plus, SplitSquareHorizontal, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useRouter } from 'vue-router';
import { toast } from 'vue-sonner';
import { useApiForm } from '@/core/api';
import ConfirmDialog from '@/core/components/common/ConfirmDialog.vue';
import InputError from '@/core/components/form/InputError.vue';
import SearchableSelect from '@/core/components/form/SearchableSelect.vue';
import { Button } from '@/core/components/ui/button';
import { Input } from '@/core/components/ui/input';
import { Label } from '@/core/components/ui/label';
import { Spinner } from '@/core/components/ui/spinner';
import { formatMoney } from '@/core/lib/money';
import { categoryOptions, useCategories } from '@/modules/categories';
import { useWallets } from '@/modules/wallets';
import { useConfirmReceipt, useRejectReceipt, useSaveDraft } from '../api';
import type { DraftInput, Receipt } from '../api';
import { flagMessages } from '../status';

/*
 * Review of what was read (BR-H08, BR-H09): every field can be corrected and
 * nothing becomes a transaction until Simpan. Amounts and checks come from
 * the server; this form only edits and shows them.
 */
const props = defineProps<{
    receipt: Receipt;
    editable: boolean;
}>();

const router = useRouter();
const categoriesQuery = useCategories();
const walletsQuery = useWallets();
const saveDraft = useSaveDraft();
const confirmReceipt = useConfirmReceipt();
const reject = useRejectReceipt();

function draftOf(receipt: Receipt): DraftInput {
    return {
        merchant: receipt.merchant ?? '',
        receipt_date: receipt.receipt_date ?? '',
        total: receipt.total !== null ? String(receipt.total) : '',
        category_id: receipt.category_id,
        wallet_id: receipt.wallet_id,
        items: (receipt.items ?? []).map((item) => ({
            name: item.name,
            qty: item.qty,
            total: String(item.total),
            category_id: item.category_id,
        })),
    };
}

const initial = ref(JSON.stringify(draftOf(props.receipt)));
const form = useApiForm<DraftInput>(draftOf(props.receipt));
const dirty = computed(() => JSON.stringify(form.values) !== initial.value);

const categoryChoices = computed(() =>
    categoryOptions(categoriesQuery.data.value?.expense ?? []),
);
const walletChoices = computed(() =>
    (walletsQuery.data.value?.wallets ?? [])
        .filter((w) => !w.is_archived)
        .map((w) => ({ value: w.id, label: w.name })),
);

const toId = (value: number | string | null) =>
    value === null ? null : Number(value);

/** Errors of confirm/cancel belong to the receipt, not one field. */
const confirmError = computed(
    () =>
        form.errors.value.status ??
        form.errors.value.mode ??
        form.errors.value.general,
);

function addItem(): void {
    form.values.items.push({
        name: '',
        qty: 1,
        total: '',
        category_id: null,
    });
}

async function save(): Promise<boolean> {
    const saved = await form.submit((values) =>
        saveDraft.mutateAsync({ id: props.receipt.id, input: { ...values } }),
    );
    if (saved) {
        initial.value = JSON.stringify(form.values);
    }

    return saved !== undefined;
}

async function onlySave(): Promise<void> {
    if (await save()) {
        toast.success(
            'Perubahan disimpan. Belum jadi transaksi sampai kamu menekan Simpan.',
        );
    }
}

/* Simpan: corrections first (if any), then confirm (BR-H07: twice is harmless). */
async function confirm(mode: 'total' | 'split'): Promise<void> {
    if (dirty.value && !(await save())) {
        return;
    }

    const result = await form.submit(() =>
        confirmReceipt.mutateAsync({ id: props.receipt.id, mode }),
    );
    if (result) {
        toast.success(result.message);
        await router.push({ name: 'transactions.index' });
    }
}

const rejectOpen = ref(false);

async function doReject(): Promise<void> {
    const result = await form.submit(() =>
        reject.mutateAsync(props.receipt.id),
    );
    rejectOpen.value = false;
    if (result) {
        toast.success(result.message);
        await router.push({ name: 'receipts.index' });
    }
}
</script>

<template>
    <div class="flex flex-col gap-4">
        <div
            v-if="receipt.flags.length > 0"
            class="flex flex-col gap-2 rounded-xl bg-warning/10 p-3 text-sm text-warning"
            role="alert"
        >
            <p v-for="flag in receipt.flags" :key="flag" class="flex gap-2">
                <CircleAlert class="mt-0.5 size-4 shrink-0" />
                {{ flagMessages[flag] ?? flag }}
            </p>
        </div>

        <p class="text-xs text-muted-foreground">
            Belum tersimpan sebagai transaksi. Periksa hasil baca, ubah bila
            perlu, lalu tekan Simpan.
        </p>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2 sm:col-span-2">
                <Label for="receipt-total">Total dibayar</Label>
                <Input
                    id="receipt-total"
                    v-model="form.values.total"
                    inputmode="numeric"
                    class="h-11 text-lg font-semibold tabular-nums"
                    :disabled="!editable"
                />
                <InputError :message="form.errors.value.total" />
            </div>
            <div class="grid gap-2">
                <Label for="receipt-merchant">Toko / penerima</Label>
                <Input
                    id="receipt-merchant"
                    v-model="form.values.merchant"
                    maxlength="120"
                    :disabled="!editable"
                />
                <InputError :message="form.errors.value.merchant" />
            </div>
            <div class="grid gap-2">
                <Label for="receipt-date">Tanggal</Label>
                <Input
                    id="receipt-date"
                    v-model="form.values.receipt_date"
                    type="date"
                    :disabled="!editable"
                />
                <InputError :message="form.errors.value.receipt_date" />
            </div>
            <div class="grid gap-2">
                <Label for="receipt-category">Kategori</Label>
                <SearchableSelect
                    id="receipt-category"
                    :model-value="form.values.category_id"
                    :options="categoryChoices"
                    placeholder="Pilih kategori"
                    :disabled="!editable"
                    @update:model-value="form.values.category_id = toId($event)"
                />
                <InputError :message="form.errors.value.category_id" />
            </div>
            <div class="grid gap-2">
                <Label for="receipt-wallet">Dompet</Label>
                <SearchableSelect
                    id="receipt-wallet"
                    :model-value="form.values.wallet_id"
                    :options="walletChoices"
                    placeholder="Pilih dompet"
                    :disabled="!editable"
                    @update:model-value="form.values.wallet_id = toId($event)"
                />
                <InputError :message="form.errors.value.wallet_id" />
            </div>
        </div>

        <div class="flex flex-col gap-2">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-semibold">
                    Item
                    <span
                        v-if="receipt.items?.length"
                        class="font-normal text-muted-foreground"
                    >
                        · jumlah terbaca {{ receipt.items.length }} item
                    </span>
                </h3>
                <Button
                    v-if="editable"
                    type="button"
                    variant="ghost"
                    size="sm"
                    @click="addItem"
                >
                    <Plus class="size-4" /> Item
                </Button>
            </div>
            <p
                v-if="form.values.items.length === 0"
                class="text-sm text-muted-foreground"
            >
                Tidak ada daftar item (mis. bukti transfer).
            </p>
            <div
                v-for="(item, i) in form.values.items"
                :key="i"
                class="grid grid-cols-[1fr_4rem_7rem_auto] items-start gap-2 rounded-xl border p-2 sm:grid-cols-[1fr_4rem_7rem_10rem_auto]"
                data-test="receipt-item"
            >
                <Input
                    v-model="item.name"
                    :aria-label="`Nama item ${i + 1}`"
                    placeholder="Nama item"
                    :disabled="!editable"
                />
                <Input
                    v-model="item.qty"
                    :aria-label="`Jumlah item ${i + 1}`"
                    inputmode="decimal"
                    :disabled="!editable"
                />
                <Input
                    v-model="item.total"
                    :aria-label="`Harga item ${i + 1}`"
                    inputmode="numeric"
                    class="tabular-nums"
                    :disabled="!editable"
                />
                <SearchableSelect
                    :model-value="item.category_id"
                    :options="categoryChoices"
                    placeholder="Kategori struk"
                    clearable
                    class="col-span-3 row-start-2 sm:col-span-1 sm:row-start-auto"
                    :disabled="!editable"
                    @update:model-value="item.category_id = toId($event)"
                />
                <Button
                    v-if="editable"
                    type="button"
                    variant="ghost"
                    size="icon"
                    :aria-label="`Hapus item ${i + 1}`"
                    class="col-start-4 row-start-1 sm:col-start-auto"
                    @click="form.values.items.splice(i, 1)"
                >
                    <Trash2 class="size-4" />
                </Button>
                <InputError
                    class="col-span-full"
                    :message="
                        form.errors.value[`items.${i}.name`] ??
                        form.errors.value[`items.${i}.total`]
                    "
                />
            </div>
            <p
                v-if="receipt.items?.length"
                class="text-xs text-muted-foreground tabular-nums"
            >
                Jumlah item tersimpan:
                {{ formatMoney(receipt.items_total ?? 0) }}
                <template v-if="receipt.discount > 0">
                    · diskon {{ formatMoney(receipt.discount) }}
                </template>
                <template v-if="receipt.tax > 0">
                    · pajak {{ formatMoney(receipt.tax) }}
                </template>
            </p>
        </div>

        <InputError :message="confirmError" />

        <div
            v-if="editable"
            class="flex flex-col gap-2 pt-2 sm:flex-row sm:flex-wrap"
        >
            <Button
                type="button"
                class="sm:flex-1"
                :disabled="form.processing.value"
                @click="confirm('total')"
            >
                <Spinner v-if="form.processing.value" />
                Simpan
            </Button>
            <Button
                v-if="form.values.items.length > 0"
                type="button"
                variant="outline"
                class="sm:flex-1"
                :disabled="form.processing.value"
                @click="confirm('split')"
            >
                <SplitSquareHorizontal class="size-4" />
                Pecah per item
            </Button>
            <Button
                v-if="dirty"
                type="button"
                variant="ghost"
                :disabled="form.processing.value"
                @click="onlySave"
            >
                Simpan perubahan saja
            </Button>
            <Button
                type="button"
                variant="ghost"
                class="text-destructive"
                @click="rejectOpen = true"
            >
                Batal
            </Button>
        </div>

        <ConfirmDialog
            v-model:open="rejectOpen"
            title="Batalkan struk ini?"
            description="Tidak ada transaksi yang dibuat dari struk ini."
            confirm-label="Ya, batalkan"
            :processing="reject.isPending.value"
            @confirm="doReject"
        />
    </div>
</template>
