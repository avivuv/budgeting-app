<script setup lang="ts">
import { computed, ref } from 'vue';
import { Tags, Trash2, X } from '@lucide/vue';
import SearchableSelect from '@/core/components/form/SearchableSelect.vue';
import { Button } from '@/core/components/ui/button';
import { categoryOptions, useCategories } from '@/modules/categories';

/*
 * Bulk actions for the selected rows (docs/07 §4): change category or delete.
 * The server checks permission per transaction and changes nothing when one
 * is refused (BR-B09).
 */
defineProps<{
    count: number;
    processing: boolean;
}>();

const emit = defineEmits<{
    changeCategory: [categoryId: number];
    delete: [];
    clear: [];
}>();

const categories = useCategories();
const categoryId = ref<number | string | null>(null);

const options = computed(() => {
    const all = categories.data.value?.all ?? [];

    return categoryOptions(all).map((option) => ({
        ...option,
        group: option.indent ? 'Sub-kategori' : 'Kategori',
    }));
});
</script>

<template>
    <div
        class="sticky top-2 z-20 flex flex-wrap items-center gap-2 rounded-2xl border bg-background p-3 shadow-md"
        role="region"
        aria-label="Aksi untuk transaksi terpilih"
    >
        <p class="text-sm font-medium">{{ count }} dipilih</p>
        <SearchableSelect
            v-model="categoryId"
            :options="options"
            placeholder="Pindahkan ke kategori…"
            class="w-64"
        />
        <Button
            size="sm"
            :disabled="categoryId === null || processing"
            @click="emit('changeCategory', Number(categoryId))"
        >
            <Tags class="size-4" /> Ubah kategori
        </Button>
        <Button
            size="sm"
            variant="destructive"
            :disabled="processing"
            @click="emit('delete')"
        >
            <Trash2 class="size-4" /> Hapus
        </Button>
        <Button
            size="sm"
            variant="ghost"
            class="ml-auto"
            :disabled="processing"
            aria-label="Batal pilih"
            @click="emit('clear')"
        >
            <X class="size-4" />
        </Button>
    </div>
</template>
