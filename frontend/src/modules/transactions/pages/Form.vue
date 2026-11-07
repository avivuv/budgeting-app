<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import {
    ArrowDownLeft,
    ArrowLeftRight,
    ArrowUpRight,
    History,
    Sparkles,
} from '@lucide/vue';
import { toast } from 'vue-sonner';
import { useApiForm } from '@/core/api';
import InputError from '@/core/components/form/InputError.vue';
import SearchableSelect from '@/core/components/form/SearchableSelect.vue';
import type { SearchableOption } from '@/core/components/form/SearchableSelect.vue';
import { Button } from '@/core/components/ui/button';
import { Card, CardContent } from '@/core/components/ui/card';
import { Input } from '@/core/components/ui/input';
import { Label } from '@/core/components/ui/label';
import { Spinner } from '@/core/components/ui/spinner';
import { categoryOptions, useCategories } from '@/modules/categories';
import { useWallets } from '@/modules/wallets';
import type { Wallet } from '@/modules/wallets';
import { useSession } from '@/core/stores/session';
import type { TransactionSaveResult } from '../api';
import {
    useCreateTransaction,
    useParseTransaction,
    useTransaction,
    useTransactionHistory,
    useUpdateTransaction,
} from '../api';
import type { ParsedTransaction, TransactionType } from '../api';
import { todayIn } from '../constants';

/*
 * Add or change a transaction (docs/api-contracts/transactions.md). The amount
 * is sent as typed ("50rb", "1,5jt") and parsed by the server (BR-A03); a
 * category of another type is dropped when the type changes (BR-B02).
 */
const props = defineProps<{
    /** Edit mode when set. */
    id?: string;
}>();

const router = useRouter();
const session = useSession();

const current = useTransaction(() => (props.id ? Number(props.id) : null));
const history = useTransactionHistory(() =>
    props.id ? Number(props.id) : null,
);
const wallets = useWallets();
const categories = useCategories();
const create = useCreateTransaction();
const update = useUpdateTransaction();
const parse = useParseTransaction();

const isEdit = computed(() => Boolean(props.id));
const today = computed(() =>
    todayIn(session.currentFamily?.timezone ?? 'Asia/Jakarta'),
);

const quickText = ref('');
const quickHint = ref<string | null>(null);

const form = useApiForm({
    type: 'expense' as TransactionType,
    amount: '',
    date: today.value,
    wallet_id: null as number | null,
    to_wallet_id: null as number | null,
    category_id: null as number | null,
    note: '',
    tags: '',
});

const types: {
    value: TransactionType;
    label: string;
    icon: typeof ArrowUpRight;
    active: string;
}[] = [
    {
        value: 'expense',
        label: 'Pengeluaran',
        icon: ArrowUpRight,
        active: 'border-expense bg-expense/10 text-expense',
    },
    {
        value: 'income',
        label: 'Pemasukan',
        icon: ArrowDownLeft,
        active: 'border-income bg-income/10 text-income',
    },
    {
        value: 'transfer',
        label: 'Transfer',
        icon: ArrowLeftRight,
        active: 'border-transfer bg-transfer/10 text-transfer',
    },
];

// Fill once the saved transaction arrives in edit mode.
const filled = ref(false);
watch(
    () => current.data.value,
    (transaction) => {
        if (!transaction || filled.value) {
            return;
        }

        filled.value = true;
        form.values.type = transaction.type;
        form.values.amount = String(transaction.amount);
        form.values.date = transaction.date;
        form.values.wallet_id = transaction.wallet?.id ?? null;
        form.values.to_wallet_id = transaction.to_wallet?.id ?? null;
        form.values.category_id = transaction.category?.id ?? null;
        form.values.note = transaction.note ?? '';
        form.values.tags = (transaction.tags ?? []).join(', ');
    },
    { immediate: true },
);

// The first active wallet is the default for a new expense/income.
watch(
    () => wallets.data.value,
    (data) => {
        if (!isEdit.value && form.values.wallet_id === null) {
            form.values.wallet_id =
                data?.wallets.find((wallet) => !wallet.is_archived)?.id ?? null;
        }
    },
    { immediate: true },
);

function withCurrent(
    options: SearchableOption[],
    id: number | null | undefined,
    name: string | null | undefined,
): SearchableOption[] {
    if (id == null || options.some((option) => option.value === id)) {
        return options;
    }

    // Archived since the transaction was saved: still selectable here (BR-B05).
    return [...options, { value: id, label: `${name ?? '-'} (diarsipkan)` }];
}

const activeWallets = computed(() =>
    (wallets.data.value?.wallets ?? []).filter((wallet) => !wallet.is_archived),
);

const walletChoices = computed(() =>
    withCurrent(
        activeWallets.value.map((wallet: Wallet) => ({
            value: wallet.id,
            label: wallet.name,
        })),
        current.data.value?.wallet?.id,
        current.data.value?.wallet?.name,
    ),
);
const toWalletChoices = computed(() =>
    withCurrent(
        activeWallets.value.map((wallet: Wallet) => ({
            value: wallet.id,
            label: wallet.name,
        })),
        current.data.value?.to_wallet?.id,
        current.data.value?.to_wallet?.name,
    ),
);
const categoryChoices = computed(() =>
    form.values.type === 'transfer'
        ? []
        : withCurrent(
              categoryOptions(categories.data.value?.[form.values.type] ?? []),
              current.data.value?.category?.id,
              current.data.value?.category?.name,
          ),
);

// A category of the other type is not valid anymore (BR-B02).
watch(
    () => form.values.type,
    () => {
        const stillOffered = categoryChoices.value.some(
            (option) => option.value === form.values.category_id,
        );

        if (!stillOffered) {
            form.values.category_id = null;
        }
    },
);

async function quickFill(): Promise<void> {
    if (quickText.value.trim() === '') {
        return;
    }

    quickHint.value = null;

    try {
        const [preview] = await parse.mutateAsync(quickText.value);

        if (preview) {
            fillFromPreview(preview);
        }
    } catch {
        // 422 details are shown by the global notice.
    }
}

const FIELD_LABELS: Record<string, string> = {
    amount: 'nominal',
    category_id: 'kategori',
    to_wallet_id: 'dompet tujuan',
};

function fillFromPreview(preview: ParsedTransaction): void {
    form.values.type = preview.type;
    void nextTick(() => {
        form.values.amount =
            preview.amount !== null ? String(preview.amount) : '';
        form.values.date = preview.date ?? form.values.date;
        form.values.wallet_id = preview.wallet_id ?? form.values.wallet_id;
        form.values.to_wallet_id = preview.to_wallet_id;
        form.values.category_id = preview.category_id;
        form.values.note = preview.note ?? '';
        form.values.tags = preview.tags.join(', ');
    });

    quickHint.value = preview.complete
        ? 'Form sudah terisi. Periksa lalu simpan.'
        : `Lengkapi ${preview.missing.map((field) => FIELD_LABELS[field] ?? field).join(', ')} di bawah.`;
}

async function submit(addAnother = false): Promise<void> {
    const saving = isEdit.value
        ? update.mutateAsync({ id: Number(props.id), ...form.values })
        : create.mutateAsync({ ...form.values });

    const result = (await form.submit(() => saving)) as
        | TransactionSaveResult
        | undefined;

    if (result === undefined) {
        return;
    }

    const warnings = result.meta?.warnings ?? [];
    const message = isEdit.value
        ? 'Transaksi diperbarui.'
        : 'Transaksi tersimpan.';

    // BR-C03: saved, but the wallet is now negative.
    if (warnings.length > 0) {
        toast.warning(`${message} ${warnings.join(' ')}`);
    } else {
        toast.success(message);
    }

    if (addAnother && !isEdit.value) {
        form.values.amount = '';
        form.values.note = '';
        form.values.tags = '';
        quickText.value = '';
        quickHint.value = null;

        return;
    }

    await router.push({ name: 'transactions.index' });
}

function cancel(): void {
    void router.push({ name: 'transactions.index' });
}
</script>

<template>
    <div class="mx-auto flex w-full max-w-2xl flex-col gap-6">
        <div class="space-y-0.5">
            <h2 class="text-xl font-semibold tracking-tight">
                {{ isEdit ? 'Ubah transaksi' : 'Tambah transaksi' }}
            </h2>
            <p class="text-sm text-muted-foreground">
                Nominal boleh ditulis singkat: 50rb, 1,5jt, atau 250.000.
            </p>
        </div>

        <Card v-if="!isEdit">
            <CardContent class="flex flex-col gap-3">
                <form class="grid gap-2" @submit.prevent="quickFill">
                    <Label for="quick-entry">Ketik cepat</Label>
                    <div class="flex gap-2">
                        <Input
                            id="quick-entry"
                            v-model="quickText"
                            autocomplete="off"
                            placeholder="bensin 50rb @gopay kemarin"
                            class="h-11"
                        />
                        <Button
                            type="submit"
                            variant="secondary"
                            class="h-11 shrink-0"
                            :disabled="parse.isPending.value"
                        >
                            <Spinner v-if="parse.isPending.value" />
                            <Sparkles v-else class="size-4" />
                            Isi form
                        </Button>
                    </div>
                    <InputError :message="parse.error.value?.message" />
                    <p class="text-xs text-muted-foreground">
                        {{
                            quickHint ??
                            'Contoh: "makan siang 35rb", "+ gaji 8jt @bca", "tf 500rb bca ke gopay", "!transportasi parkir 5rb #kantor".'
                        }}
                    </p>
                </form>
                <p class="text-xs text-muted-foreground">
                    Punya struk atau bukti transfer?
                    <RouterLink
                        :to="{ name: 'receipts.index' }"
                        class="font-medium text-primary underline-offset-4 hover:underline"
                        >Scan struk</RouterLink
                    >
                </p>
            </CardContent>
        </Card>

        <Card>
            <CardContent>
                <form class="grid gap-5" @submit.prevent="submit(false)">
                    <div class="grid grid-cols-3 gap-2" role="radiogroup">
                        <button
                            v-for="option in types"
                            :key="option.value"
                            type="button"
                            role="radio"
                            :aria-checked="form.values.type === option.value"
                            class="flex items-center justify-center gap-1.5 rounded-lg border px-2 py-2.5 text-sm font-medium transition-colors"
                            :class="
                                form.values.type === option.value
                                    ? option.active
                                    : 'text-muted-foreground hover:bg-muted'
                            "
                            @click="form.values.type = option.value"
                        >
                            <component :is="option.icon" class="size-4" />
                            {{ option.label }}
                        </button>
                    </div>
                    <InputError :message="form.errors.value.type" />

                    <div class="grid gap-2">
                        <Label for="amount">Nominal</Label>
                        <Input
                            id="amount"
                            v-model="form.values.amount"
                            inputmode="text"
                            autocomplete="off"
                            class="h-12 text-lg font-semibold tabular-nums"
                            placeholder="50rb"
                            required
                        />
                        <InputError :message="form.errors.value.amount" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="date">Tanggal</Label>
                            <Input
                                id="date"
                                v-model="form.values.date"
                                type="date"
                                :max="today"
                                required
                            />
                            <InputError :message="form.errors.value.date" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="wallet_id">
                                {{
                                    form.values.type === 'transfer'
                                        ? 'Dari dompet'
                                        : 'Dompet'
                                }}
                            </Label>
                            <SearchableSelect
                                id="wallet_id"
                                v-model="form.values.wallet_id"
                                :options="walletChoices"
                                placeholder="Cari dompet…"
                            />
                            <InputError
                                :message="form.errors.value.wallet_id"
                            />
                        </div>
                    </div>

                    <div
                        v-if="form.values.type === 'transfer'"
                        class="grid gap-2"
                    >
                        <Label for="to_wallet_id">Ke dompet</Label>
                        <SearchableSelect
                            id="to_wallet_id"
                            v-model="form.values.to_wallet_id"
                            :options="toWalletChoices"
                            placeholder="Cari dompet tujuan…"
                        />
                        <p class="text-xs text-muted-foreground">
                            Transfer hanya memindahkan saldo, tidak dihitung
                            sebagai pemasukan atau pengeluaran. Bayar tagihan
                            kartu kredit juga dicatat sebagai transfer.
                        </p>
                        <InputError :message="form.errors.value.to_wallet_id" />
                    </div>

                    <div v-else class="grid gap-2">
                        <Label for="category_id">Kategori</Label>
                        <SearchableSelect
                            id="category_id"
                            v-model="form.values.category_id"
                            :options="categoryChoices"
                            placeholder="Cari kategori atau kata kunci (mis. bensin)…"
                        />
                        <InputError :message="form.errors.value.category_id" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="note">Catatan (opsional)</Label>
                        <Input
                            id="note"
                            v-model="form.values.note"
                            maxlength="255"
                            placeholder="Bensin motor, makan siang kantor…"
                        />
                        <InputError :message="form.errors.value.note" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="tags">Tag (opsional)</Label>
                        <Input
                            id="tags"
                            v-model="form.values.tags"
                            placeholder="mudik, liburan-bali"
                        />
                        <InputError :message="form.errors.value.tags" />
                    </div>

                    <InputError :message="form.errors.value.general" />

                    <div
                        class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end"
                    >
                        <Button variant="outline" type="button" @click="cancel">
                            Batal
                        </Button>
                        <Button
                            v-if="!isEdit"
                            type="button"
                            variant="secondary"
                            :disabled="form.processing.value"
                            @click="submit(true)"
                        >
                            Simpan &amp; tambah lagi
                        </Button>
                        <Button type="submit" :disabled="form.processing.value">
                            <Spinner v-if="form.processing.value" />
                            Simpan
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>

        <Card v-if="isEdit && (history.data.value?.length ?? 0) > 0">
            <CardContent class="flex flex-col gap-4">
                <h3 class="flex items-center gap-2 text-sm font-semibold">
                    <History class="size-4" /> Riwayat perubahan
                </h3>
                <ol class="flex flex-col gap-3 border-l pl-4">
                    <li
                        v-for="(entry, index) in history.data.value"
                        :key="index"
                        class="text-sm"
                    >
                        <p>
                            <span class="font-medium">{{ entry.who }}</span>
                            {{ entry.title }}
                            <span class="text-xs text-muted-foreground">
                                ·
                                {{ new Date(entry.at).toLocaleString('id-ID') }}
                            </span>
                        </p>
                        <ul
                            v-if="entry.changes.length"
                            class="mt-1 text-xs text-muted-foreground"
                        >
                            <li
                                v-for="change in entry.changes"
                                :key="change.field"
                            >
                                {{ change.field }}: {{ change.old }} →
                                <span class="font-medium text-foreground">
                                    {{ change.new }}
                                </span>
                            </li>
                        </ul>
                    </li>
                </ol>
                <p class="text-xs text-muted-foreground">
                    Riwayat disimpan 30 hari.
                </p>
            </CardContent>
        </Card>
    </div>
</template>
