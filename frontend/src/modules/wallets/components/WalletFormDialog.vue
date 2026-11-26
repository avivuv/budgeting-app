<script setup lang="ts">
import { computed, watch } from 'vue';
import { toast } from 'vue-sonner';
import { useApiForm } from '@/core/api';
import InputError from '@/core/components/form/InputError.vue';
import NativeSelect from '@/core/components/form/NativeSelect.vue';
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
import { useCreateWallet, useUpdateWallet } from '../api';
import type { Wallet, WalletTypeOption } from '../api';

/*
 * Create or change a wallet (docs/api-contracts/wallets.md). The opening
 * balance is sent as typed ("1,5jt", "-2jt"); the server parses it with
 * AmountParser (BR-A03) — there is no parser copy in the SPA.
 */
const props = defineProps<{
    wallet: Wallet | null;
    walletTypes: WalletTypeOption[];
}>();

const open = defineModel<boolean>('open', { required: true });

const create = useCreateWallet();
const update = useUpdateWallet();

const form = useApiForm({
    name: '',
    type: 'cash' as Wallet['type'],
    initial_balance: '',
});

const title = computed(() => (props.wallet ? 'Ubah dompet' : 'Tambah dompet'));

// The dialog is reused: fill it from the chosen wallet on every open.
watch(open, (isOpen) => {
    if (!isOpen) {
        return;
    }

    form.clearErrors();
    form.values.name = props.wallet?.name ?? '';
    form.values.type = props.wallet?.type ?? 'cash';
    form.values.initial_balance = props.wallet
        ? String(props.wallet.initial_balance)
        : '';
});

async function submit(): Promise<void> {
    const saving = props.wallet
        ? update.mutateAsync({ id: props.wallet.id, ...form.values })
        : create.mutateAsync({ ...form.values });

    const result = await form.submit(() => saving);

    if (result === undefined) {
        return;
    }

    toast.success(props.wallet ? 'Dompet diperbarui.' : 'Dompet ditambahkan.');
    open.value = false;
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>{{ title }}</DialogTitle>
                <DialogDescription>
                    Dompet adalah tempat uang disimpan: tunai, rekening bank,
                    e-wallet, atau kartu kredit.
                </DialogDescription>
            </DialogHeader>

            <form class="grid gap-4" @submit.prevent="submit">
                <div class="grid gap-2">
                    <Label for="wallet-name">Nama</Label>
                    <Input
                        id="wallet-name"
                        v-model="form.values.name"
                        name="name"
                        placeholder="BCA, GoPay, Tunai…"
                        maxlength="50"
                        required
                        autofocus
                    />
                    <InputError :message="form.errors.value.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="wallet-type">Jenis</Label>
                    <NativeSelect
                        id="wallet-type"
                        v-model="form.values.type"
                        name="type"
                        required
                    >
                        <option
                            v-for="option in walletTypes"
                            :key="option.value"
                            :value="option.value"
                        >
                            {{ option.label }}
                        </option>
                    </NativeSelect>
                    <InputError :message="form.errors.value.type" />
                </div>

                <div class="grid gap-2">
                    <Label for="wallet-balance">Saldo awal</Label>
                    <Input
                        id="wallet-balance"
                        v-model="form.values.initial_balance"
                        name="initial_balance"
                        inputmode="text"
                        placeholder="Contoh: 1.500.000 atau 1,5jt"
                    />
                    <p class="text-xs text-muted-foreground">
                        Saldo saat mulai dicatat. Untuk kartu kredit, isi
                        tagihan berjalan sebagai angka minus (misal -500rb).
                    </p>
                    <InputError :message="form.errors.value.initial_balance" />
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
