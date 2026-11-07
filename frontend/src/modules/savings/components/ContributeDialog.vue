<script setup lang="ts">
import { watch } from 'vue';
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
import { useContribute } from '../api';
import type { ContributionInput, SavingGoal } from '../api';

/* Add money to, or take it out of, a goal without a wallet (BR-K02). */
const props = defineProps<{
    goal: SavingGoal | null;
}>();

const open = defineModel<boolean>('open', { required: true });

const contribute = useContribute();
const form = useApiForm<ContributionInput>({
    direction: 'deposit',
    amount: '',
});

watch(open, (isOpen) => {
    if (isOpen) {
        form.clearErrors();
        form.reset();
    }
});

async function submit(): Promise<void> {
    const goal = props.goal;
    if (!goal) {
        return;
    }

    const result = await form.submit((values) =>
        contribute.mutateAsync({ id: goal.id, input: { ...values } }),
    );

    if (result) {
        toast.success(result.message);
        open.value = false;
    }
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent v-if="goal" class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>{{ goal.name }}</DialogTitle>
                <DialogDescription>
                    Terkumpul {{ goal.progress_formatted }} dari
                    {{ goal.target_formatted }}.
                </DialogDescription>
            </DialogHeader>

            <form class="grid gap-4" @submit.prevent="submit">
                <div class="grid gap-2">
                    <Label for="contribute-direction">Jenis</Label>
                    <NativeSelect
                        id="contribute-direction"
                        v-model="form.values.direction"
                    >
                        <option value="deposit">Setor</option>
                        <option value="withdraw">Ambil</option>
                    </NativeSelect>
                    <InputError :message="form.errors.value.direction" />
                </div>
                <div class="grid gap-2">
                    <Label for="contribute-amount">Nominal</Label>
                    <Input
                        id="contribute-amount"
                        v-model="form.values.amount"
                        placeholder="500rb"
                        class="h-11 text-lg font-semibold tabular-nums"
                        required
                    />
                    <InputError :message="form.errors.value.amount" />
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
