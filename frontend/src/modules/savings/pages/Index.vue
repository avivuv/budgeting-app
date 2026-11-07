<script setup lang="ts">
import { HandCoins, Pencil, Plus, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import { toastError } from '@/core/api';
import ConfirmDialog from '@/core/components/common/ConfirmDialog.vue';
import PageHeading from '@/core/components/common/PageHeading.vue';
import { Button } from '@/core/components/ui/button';
import { Card, CardContent } from '@/core/components/ui/card';
import { Skeleton } from '@/core/components/ui/skeleton';
import { useDeleteSavingGoal, useSavingGoals } from '../api';
import type { SavingGoal } from '../api';
import ContributeDialog from '../components/ContributeDialog.vue';
import SavingGoalCard from '../components/SavingGoalCard.vue';
import SavingGoalFormDialog from '../components/SavingGoalFormDialog.vue';

const goals = useSavingGoals();
const remove = useDeleteSavingGoal();

const list = computed(() => goals.data.value?.data ?? []);
const canManage = computed(() => goals.data.value?.meta.can_manage ?? false);
const canContribute = computed(
    () => goals.data.value?.meta.can_contribute ?? false,
);

const formOpen = ref(false);
const contributeOpen = ref(false);
const confirmOpen = ref(false);
const selected = ref<SavingGoal | null>(null);

function openForm(goal: SavingGoal | null): void {
    selected.value = goal;
    formOpen.value = true;
}

function openContribute(goal: SavingGoal): void {
    selected.value = goal;
    contributeOpen.value = true;
}

function askDelete(goal: SavingGoal): void {
    selected.value = goal;
    confirmOpen.value = true;
}

async function destroy(): Promise<void> {
    const goal = selected.value;
    if (!goal) {
        return;
    }
    try {
        await remove.mutateAsync(goal.id);
        toast.success(`Tujuan ${goal.name} dihapus.`);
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
            title="Tujuan tabungan"
            description="Pantau dana darurat, liburan, atau barang impian keluarga."
        >
            <template v-if="canManage" #actions>
                <Button @click="openForm(null)">
                    <Plus class="size-4" /> Tujuan baru
                </Button>
            </template>
        </PageHeading>

        <Skeleton v-if="goals.isPending.value" class="h-40 rounded-2xl" />

        <div
            v-else-if="list.length === 0"
            class="rounded-2xl border border-dashed p-10 text-center"
        >
            <p class="font-medium">Belum ada tujuan tabungan</p>
            <p class="mt-1 text-sm text-muted-foreground">
                Contoh: dana darurat Rp 15 jt, dihubungkan ke rekening tabungan.
            </p>
        </div>

        <Card v-else class="gap-0 rounded-2xl py-0">
            <CardContent class="divide-y px-0">
                <div
                    v-for="goal in list"
                    :key="goal.id"
                    class="px-4 py-4 md:px-6"
                >
                    <SavingGoalCard :goal="goal">
                        <template #actions>
                            <div class="flex shrink-0 gap-1">
                                <Button
                                    v-if="canContribute && !goal.wallet_id"
                                    variant="ghost"
                                    size="icon"
                                    class="size-9"
                                    :aria-label="`Setor atau ambil ${goal.name}`"
                                    @click="openContribute(goal)"
                                >
                                    <HandCoins class="size-4" />
                                </Button>
                                <template v-if="canManage">
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        class="size-9"
                                        :aria-label="`Ubah ${goal.name}`"
                                        @click="openForm(goal)"
                                    >
                                        <Pencil class="size-4" />
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        class="size-9 text-muted-foreground hover:text-destructive"
                                        :aria-label="`Hapus ${goal.name}`"
                                        @click="askDelete(goal)"
                                    >
                                        <Trash2 class="size-4" />
                                    </Button>
                                </template>
                            </div>
                        </template>
                    </SavingGoalCard>
                </div>
            </CardContent>
        </Card>

        <SavingGoalFormDialog v-model:open="formOpen" :goal="selected" />
        <ContributeDialog v-model:open="contributeOpen" :goal="selected" />
        <ConfirmDialog
            v-model:open="confirmOpen"
            :title="`Hapus tujuan ${selected?.name ?? ''}?`"
            description="Dompet dan transaksi tidak ikut terhapus."
            confirm-label="Hapus"
            :processing="remove.isPending.value"
            @confirm="destroy"
        />
    </div>
</template>
