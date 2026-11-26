<script setup lang="ts">
import { computed, ref, watch } from 'vue';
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
import { Label } from '@/core/components/ui/label';
import { Spinner } from '@/core/components/ui/spinner';
import { useMergeCategory } from '../api';
import type { Category } from '../api';
import { categoryOptions } from '../options';

/*
 * Merge (BR-E03): every transaction and budget of this category moves to the
 * target, then the category is deleted. Same type only, target not archived.
 */
const props = defineProps<{
    category: Category | null;
    /** Categories of the same type, the source included. */
    candidates: Category[];
}>();

const open = defineModel<boolean>('open', { required: true });

const merge = useMergeCategory();
const form = useApiForm({ target_id: null as number | null });

const targets = computed(() =>
    categoryOptions(props.candidates, { excludeId: props.category?.id }),
);

watch(open, (isOpen) => {
    if (isOpen) {
        form.clearErrors();
        form.values.target_id = null;
    }
});

async function submit(): Promise<void> {
    if (!props.category) {
        return;
    }

    const result = await form.submit(() =>
        merge.mutateAsync({
            id: props.category?.id as number,
            target_id: form.values.target_id as number,
        }),
    );

    if (result === undefined) {
        return;
    }

    toast.success('Kategori digabungkan.');
    open.value = false;
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent v-if="category" class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Gabungkan "{{ category.name }}"</DialogTitle>
                <DialogDescription>
                    Semua transaksi dipindahkan ke kategori tujuan, lalu
                    kategori ini dihapus. Tindakan ini tidak bisa dibatalkan.
                </DialogDescription>
            </DialogHeader>

            <form class="grid gap-4" @submit.prevent="submit">
                <div class="grid gap-2">
                    <Label for="merge-target">Kategori tujuan</Label>
                    <SearchableSelect
                        id="merge-target"
                        v-model="form.values.target_id"
                        :options="targets"
                        placeholder="Cari kategori tujuan…"
                    />
                    <InputError
                        :message="
                            form.errors.value.target_id ??
                            form.errors.value.general
                        "
                    />
                </div>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="open = false"
                    >
                        Batal
                    </Button>
                    <Button
                        type="submit"
                        variant="destructive"
                        :disabled="form.processing.value"
                    >
                        <Spinner v-if="form.processing.value" />
                        Gabungkan
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
