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
import { useCreateCategory, useUpdateCategory } from '../api';
import type { Category, CategoryType } from '../api';
import { categoryOptions, keywordsToText } from '../options';

/*
 * Create or change a category (docs/api-contracts/categories.md). A category
 * sits at most two levels deep (BR-E01), so the parent list only offers
 * top-level categories of the same type.
 */
const props = defineProps<{
    category: Category | null;
    defaultType: CategoryType;
    /** Top-level categories per type, used for the parent select. */
    parents: Record<CategoryType, Category[]>;
}>();

const open = defineModel<boolean>('open', { required: true });

const create = useCreateCategory();
const update = useUpdateCategory();

const form = useApiForm({
    type: 'expense' as CategoryType,
    name: '',
    parent_id: null as number | null,
    keywords: '',
});

const hasChildren = computed(() => (props.category?.children?.length ?? 0) > 0);

// A parent must share the type (BR-E01); drop a stale choice when it changes.
const parentOptions = computed(() =>
    categoryOptions(props.parents[form.values.type], {
        excludeId: props.category?.id,
    }),
);

watch(
    () => form.values.type,
    () => {
        const stillOffered = parentOptions.value.some(
            (option) => option.value === form.values.parent_id,
        );

        if (!stillOffered) {
            form.values.parent_id = null;
        }
    },
);

watch(open, (isOpen) => {
    if (!isOpen) {
        return;
    }

    form.clearErrors();
    form.values.type = props.category?.type ?? props.defaultType;
    form.values.name = props.category?.name ?? '';
    form.values.parent_id = props.category?.parent_id ?? null;
    form.values.keywords = keywordsToText(props.category?.keywords ?? []);
});

async function submit(): Promise<void> {
    const saving = props.category
        ? update.mutateAsync({ id: props.category.id, ...form.values })
        : create.mutateAsync({ ...form.values });

    const result = await form.submit(() => saving);

    if (result === undefined) {
        return;
    }

    toast.success(
        props.category ? 'Kategori diperbarui.' : 'Kategori ditambahkan.',
    );
    open.value = false;
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>
                    {{ category ? 'Ubah kategori' : 'Tambah kategori' }}
                </DialogTitle>
                <DialogDescription>
                    Kata kunci membantu menebak kategori dari catatan, misalnya
                    "bensin" → Transportasi.
                </DialogDescription>
            </DialogHeader>

            <form class="grid gap-4" @submit.prevent="submit">
                <div class="grid gap-2">
                    <Label for="category-type">Jenis</Label>
                    <NativeSelect
                        id="category-type"
                        v-model="form.values.type"
                        name="type"
                        :disabled="hasChildren"
                    >
                        <option value="expense">Pengeluaran</option>
                        <option value="income">Pemasukan</option>
                    </NativeSelect>
                    <p v-if="hasChildren" class="text-xs text-muted-foreground">
                        Jenis tidak bisa diubah karena kategori ini punya
                        sub-kategori.
                    </p>
                    <InputError :message="form.errors.value.type" />
                </div>

                <div class="grid gap-2">
                    <Label for="category-name">Nama</Label>
                    <Input
                        id="category-name"
                        v-model="form.values.name"
                        name="name"
                        maxlength="50"
                        required
                        autofocus
                    />
                    <InputError :message="form.errors.value.name" />
                </div>

                <div v-if="!hasChildren" class="grid gap-2">
                    <Label for="category-parent">Induk (opsional)</Label>
                    <SearchableSelect
                        id="category-parent"
                        v-model="form.values.parent_id"
                        :options="parentOptions"
                        placeholder="Tanpa induk (kategori utama)"
                        clearable
                    />
                    <InputError :message="form.errors.value.parent_id" />
                </div>

                <div class="grid gap-2">
                    <Label for="category-keywords">Kata kunci</Label>
                    <Input
                        id="category-keywords"
                        v-model="form.values.keywords"
                        name="keywords"
                        placeholder="bensin, parkir, tol"
                    />
                    <p class="text-xs text-muted-foreground">
                        Pisahkan dengan koma.
                    </p>
                    <InputError :message="form.errors.value.keywords" />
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
