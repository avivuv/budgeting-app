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
import { useWallets } from '@/modules/wallets';
import { useSaveSavingGoal } from '../api';
import type { SavingGoal, SavingGoalInput } from '../api';

/* Create or change a goal. Progress follows the wallet, or manual deposits. */
const props = defineProps<{
    goal: SavingGoal | null;
}>();

const open = defineModel<boolean>('open', { required: true });

const walletsQuery = useWallets();
const save = useSaveSavingGoal();
const form = useApiForm<SavingGoalInput>({
    name: '',
    target_amount: '',
    wallet_id: null,
    deadline: '',
});

watch(open, (isOpen) => {
    if (isOpen) {
        form.clearErrors();
        form.values.name = props.goal?.name ?? '';
        form.values.target_amount = props.goal
            ? String(props.goal.target_amount)
            : '';
        form.values.wallet_id = props.goal?.wallet_id ?? null;
        form.values.deadline = props.goal?.deadline ?? '';
    }
});

const walletOptions = computed(() =>
    (walletsQuery.data.value?.wallets ?? [])
        .filter((w) => !w.is_archived || w.id === props.goal?.wallet_id)
        .map((w) => ({ value: w.id, label: w.name })),
);

async function submit(): Promise<void> {
    const saved = await form.submit((values) =>
        save.mutateAsync({ id: props.goal?.id, input: { ...values } }),
    );

    if (saved) {
        toast.success(
            props.goal
                ? 'Tujuan diperbarui.'
                : `Tujuan ${saved.data.name} dibuat.`,
        );
        open.value = false;
    }
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>
                    {{ goal ? 'Ubah tujuan' : 'Tujuan tabungan baru' }}
                </DialogTitle>
                <DialogDescription>
                    Progres diambil dari saldo dompet yang dipilih, atau dari
                    setoran manual bila tanpa dompet.
                </DialogDescription>
            </DialogHeader>

            <form class="grid gap-4" @submit.prevent="submit">
                <div class="grid gap-2">
                    <Label for="goal-name">Nama</Label>
                    <Input
                        id="goal-name"
                        v-model="form.values.name"
                        placeholder="Dana darurat, liburan, laptop…"
                        maxlength="80"
                        required
                    />
                    <InputError :message="form.errors.value.name" />
                </div>
                <div class="grid gap-2">
                    <Label for="goal-target">Target</Label>
                    <Input
                        id="goal-target"
                        v-model="form.values.target_amount"
                        placeholder="Contoh: 15jt"
                        required
                    />
                    <InputError :message="form.errors.value.target_amount" />
                </div>
                <div class="grid gap-2">
                    <Label for="goal-wallet">Dompet (opsional)</Label>
                    <SearchableSelect
                        id="goal-wallet"
                        :model-value="form.values.wallet_id"
                        :options="walletOptions"
                        placeholder="Tanpa dompet — setor manual"
                        clearable
                        @update:model-value="
                            form.values.wallet_id =
                                $event === null ? null : Number($event)
                        "
                    />
                    <InputError :message="form.errors.value.wallet_id" />
                </div>
                <div class="grid gap-2">
                    <Label for="goal-deadline">Tenggat (opsional)</Label>
                    <Input
                        id="goal-deadline"
                        v-model="form.values.deadline"
                        type="date"
                    />
                    <InputError :message="form.errors.value.deadline" />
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
