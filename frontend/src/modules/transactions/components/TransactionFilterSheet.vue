<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { useMediaQuery } from '@vueuse/core';
import { useQuery } from '@tanstack/vue-query';
import NativeSelect from '@/core/components/form/NativeSelect.vue';
import SearchableMultiSelect from '@/core/components/form/SearchableMultiSelect.vue';
import { Button } from '@/core/components/ui/button';
import { Input } from '@/core/components/ui/input';
import { Label } from '@/core/components/ui/label';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
} from '@/core/components/ui/sheet';
import { api } from '@/core/api';
import type { MeFamily } from '@/core/api';
import { categoryOptions, useCategories } from '@/modules/categories';
import { useSession } from '@/core/stores/session';
import type { TransactionFilters } from '../api';
import { SOURCE_LABEL } from '../constants';

/*
 * The filters that do not fit in one row (docs/15 §7): a bottom sheet on
 * phones, a side panel from tablet up. Choices come from the same API the
 * list uses; archived wallets and categories stay available so old
 * transactions remain findable.
 */
const props = defineProps<{
    filters: TransactionFilters;
}>();

const emit = defineEmits<{
    apply: [patch: Partial<TransactionFilters>];
}>();

const open = defineModel<boolean>('open', { required: true });

const session = useSession();
const wide = useMediaQuery('(min-width: 768px)');
const categories = useCategories();
const wallets = useQuery({
    queryKey: computed(() => ['wallets', session.currentFamilyId, 'filter']),
    enabled: computed(() => session.currentFamilyId !== null),
    queryFn: () =>
        api
            .get<{
                data: {
                    id: number;
                    name: string;
                    is_archived: boolean;
                }[];
            }>('/wallets', { query: { include_archived: true } })
            .then((response) => response.data),
});
const members = useQuery({
    queryKey: computed(() => ['members', session.currentFamilyId]),
    enabled: computed(() => session.currentFamilyId !== null),
    queryFn: () =>
        api
            .get<{ data: { id: number; name: string }[] }>('/members')
            .then((response) => response.data),
});
const tags = useQuery({
    queryKey: computed(() => ['tags', session.currentFamilyId]),
    enabled: computed(() => session.currentFamilyId !== null),
    queryFn: () =>
        api.get<{ data: string[] }>('/tags').then((response) => response.data),
});

type Draft = {
    category_id: (number | string)[];
    wallet_id: (number | string)[];
    user_id: (number | string)[];
    tag: (number | string)[];
    source: string;
    min: string;
    max: string;
};

const draft = ref<Draft>(fromFilters());

function fromFilters(): Draft {
    return {
        category_id: props.filters.category_id ?? [],
        wallet_id: props.filters.wallet_id ?? [],
        user_id: props.filters.user_id ?? [],
        tag: props.filters.tag ?? [],
        source: props.filters.source ?? '',
        min: props.filters.min?.toString() ?? '',
        max: props.filters.max?.toString() ?? '',
    };
}

watch(open, (isOpen) => {
    if (isOpen) {
        draft.value = fromFilters();
    }
});

const categoryChoices = computed(() =>
    categoryOptions(categories.data.value?.all ?? [], {
        includeArchived: true,
    }).map((option) => ({ ...option, group: undefined })),
);
const walletChoices = computed(() =>
    (wallets.data.value ?? []).map((wallet) => ({
        value: wallet.id,
        label: wallet.is_archived ? `${wallet.name} (diarsipkan)` : wallet.name,
    })),
);
const memberChoices = computed(() =>
    (members.data.value ?? []).map((member) => ({
        value: member.id,
        label: member.name,
    })),
);
const tagChoices = computed(() =>
    (tags.data.value ?? []).map((tag) => ({ value: tag, label: `#${tag}` })),
);

const sources = Object.entries(SOURCE_LABEL).map(([value, label]) => ({
    value,
    label,
}));

// Amounts may be typed as "50rb"; the server parses them (BR-A03).
function submit(): void {
    const values = draft.value;

    emit('apply', {
        category_id: values.category_id.map(Number),
        wallet_id: values.wallet_id.map(Number),
        user_id: values.user_id.map(Number),
        tag: values.tag.map(String),
        source: (values.source || undefined) as TransactionFilters['source'],
        min: values.min.trim() || undefined,
        max: values.max.trim() || undefined,
    });
    open.value = false;
}

function clear(): void {
    draft.value = {
        category_id: [],
        wallet_id: [],
        user_id: [],
        tag: [],
        source: '',
        min: '',
        max: '',
    };
}
</script>

<template>
    <Sheet v-model:open="open">
        <SheetContent
            :side="wide ? 'right' : 'bottom'"
            class="max-h-[90dvh] overflow-y-auto"
        >
            <SheetHeader>
                <SheetTitle>Filter transaksi</SheetTitle>
                <SheetDescription>
                    Kategori induk ikut menyertakan sub-kategorinya.
                </SheetDescription>
            </SheetHeader>

            <div class="grid gap-4 px-4">
                <div class="grid gap-2">
                    <Label for="filter-category">Kategori</Label>
                    <SearchableMultiSelect
                        id="filter-category"
                        v-model="draft.category_id"
                        :options="categoryChoices"
                        placeholder="Semua kategori"
                    />
                </div>
                <div class="grid gap-2">
                    <Label for="filter-wallet">Dompet</Label>
                    <SearchableMultiSelect
                        id="filter-wallet"
                        v-model="draft.wallet_id"
                        :options="walletChoices"
                        placeholder="Semua dompet"
                    />
                </div>
                <div class="grid gap-2">
                    <Label for="filter-member">Dicatat oleh</Label>
                    <SearchableMultiSelect
                        id="filter-member"
                        v-model="draft.user_id"
                        :options="memberChoices"
                        placeholder="Semua anggota"
                    />
                </div>
                <div v-if="tagChoices.length" class="grid gap-2">
                    <Label for="filter-tag">Tag</Label>
                    <SearchableMultiSelect
                        id="filter-tag"
                        v-model="draft.tag"
                        :options="tagChoices"
                        placeholder="Semua tag"
                    />
                </div>
                <div class="grid gap-2">
                    <Label for="filter-source">Sumber</Label>
                    <NativeSelect id="filter-source" v-model="draft.source">
                        <option value="">Semua sumber</option>
                        <option
                            v-for="source in sources"
                            :key="source.value"
                            :value="source.value"
                        >
                            {{ source.label }}
                        </option>
                    </NativeSelect>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div class="grid gap-2">
                        <Label for="filter-min">Nominal min.</Label>
                        <Input
                            id="filter-min"
                            v-model="draft.min"
                            inputmode="numeric"
                            placeholder="mis. 50rb"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="filter-max">Nominal maks.</Label>
                        <Input
                            id="filter-max"
                            v-model="draft.max"
                            inputmode="numeric"
                            placeholder="mis. 1jt"
                        />
                    </div>
                </div>
            </div>

            <SheetFooter class="flex-row gap-2">
                <Button variant="outline" class="flex-1" @click="clear">
                    Kosongkan
                </Button>
                <Button class="flex-1" @click="submit">Terapkan</Button>
            </SheetFooter>
        </SheetContent>
    </Sheet>
</template>
