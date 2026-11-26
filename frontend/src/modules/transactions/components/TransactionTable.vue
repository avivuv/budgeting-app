<script setup lang="ts">
import { computed } from 'vue';
import { ArrowDown, ArrowUp, ArrowUpDown, Pencil, Trash2 } from '@lucide/vue';
import { Button } from '@/core/components/ui/button';
import { Checkbox } from '@/core/components/ui/checkbox';
import type { Transaction } from '../api';
import { SOURCE_LABEL, TYPE_STYLE, formatDate } from '../constants';

/*
 * Desktop renderer (docs/15 §7): sortable columns (server-side) and row
 * selection for bulk actions. Phones use TransactionDayList instead.
 */
const props = defineProps<{
    items: Transaction[];
    sort: string;
    /** Rows being saved by a bulk action. */
    processing?: boolean;
}>();

const emit = defineEmits<{
    sort: [value: string];
    edit: [item: Transaction];
    delete: [item: Transaction];
}>();

const selected = defineModel<number[]>('selected', { required: true });

const selectable = computed(() => props.items.filter((item) => item.can_edit));
const allSelected = computed(
    () =>
        selectable.value.length > 0 &&
        selectable.value.every((item) => selected.value.includes(item.id)),
);

function toggleAll(value: boolean | 'indeterminate'): void {
    selected.value =
        value === true ? selectable.value.map((item) => item.id) : [];
}

function toggle(id: number, value: boolean | 'indeterminate'): void {
    selected.value =
        value === true
            ? [...selected.value, id]
            : selected.value.filter((entry) => entry !== id);
}

function sortBy(column: 'date' | 'amount'): void {
    emit('sort', props.sort === `-${column}` ? column : `-${column}`);
}

function sortIcon(column: 'date' | 'amount') {
    if (props.sort === column) {
        return ArrowUp;
    }

    return props.sort === `-${column}` ? ArrowDown : ArrowUpDown;
}
</script>

<template>
    <div class="overflow-x-auto rounded-2xl border">
        <table class="w-full text-sm">
            <thead class="bg-muted/60 text-left text-xs text-muted-foreground">
                <tr>
                    <th class="w-10 px-3 py-2">
                        <Checkbox
                            :model-value="allSelected"
                            :disabled="selectable.length === 0"
                            aria-label="Pilih semua di halaman ini"
                            @update:model-value="toggleAll"
                        />
                    </th>
                    <th class="px-3 py-2 font-medium">
                        <button
                            type="button"
                            class="inline-flex items-center gap-1"
                            @click="sortBy('date')"
                        >
                            Tanggal
                            <component
                                :is="sortIcon('date')"
                                class="size-3.5"
                            />
                        </button>
                    </th>
                    <th class="px-3 py-2 font-medium">Keterangan</th>
                    <th class="px-3 py-2 font-medium">Dompet</th>
                    <th class="px-3 py-2 font-medium">Dicatat oleh</th>
                    <th class="px-3 py-2 font-medium">Sumber</th>
                    <th class="px-3 py-2 text-right font-medium">
                        <button
                            type="button"
                            class="inline-flex items-center gap-1"
                            @click="sortBy('amount')"
                        >
                            Nominal
                            <component
                                :is="sortIcon('amount')"
                                class="size-3.5"
                            />
                        </button>
                    </th>
                    <th class="w-20 px-3 py-2">
                        <span class="sr-only">Aksi</span>
                    </th>
                </tr>
            </thead>
            <tbody class="divide-y">
                <tr
                    v-for="item in items"
                    :key="item.id"
                    class="hover:bg-muted/40"
                    :class="
                        selected.includes(item.id) ? 'bg-primary-soft/40' : ''
                    "
                    :data-test="`row-${item.id}`"
                >
                    <td class="px-3 py-2">
                        <Checkbox
                            v-if="item.can_edit"
                            :model-value="selected.includes(item.id)"
                            :aria-label="`Pilih transaksi ${item.amount_formatted}`"
                            @update:model-value="toggle(item.id, $event)"
                        />
                    </td>
                    <td class="px-3 py-2 whitespace-nowrap tabular-nums">
                        {{ formatDate(item.date) }}
                    </td>
                    <td class="max-w-72 px-3 py-2">
                        <p class="truncate font-medium">
                            <template v-if="item.type === 'transfer'">
                                Transfer ke {{ item.to_wallet?.name }}
                            </template>
                            <template v-else>{{
                                item.category?.name ?? '—'
                            }}</template>
                        </p>
                        <p
                            v-if="item.note || item.tags?.length"
                            class="truncate text-xs text-muted-foreground"
                        >
                            {{ item.note }}
                            <span v-for="tag in item.tags ?? []" :key="tag">
                                #{{ tag }}
                            </span>
                        </p>
                    </td>
                    <td class="px-3 py-2 whitespace-nowrap">
                        {{ item.wallet?.name }}
                    </td>
                    <td class="px-3 py-2 whitespace-nowrap">
                        {{ item.created_by?.name ?? 'Mantan anggota' }}
                    </td>
                    <td
                        class="px-3 py-2 whitespace-nowrap text-muted-foreground"
                    >
                        {{ SOURCE_LABEL[item.source] }}
                    </td>
                    <td
                        class="px-3 py-2 text-right font-semibold whitespace-nowrap tabular-nums"
                        :class="TYPE_STYLE[item.type].color"
                    >
                        {{ TYPE_STYLE[item.type].sign
                        }}{{ item.amount_formatted }}
                    </td>
                    <td class="px-3 py-2">
                        <div
                            v-if="item.can_edit"
                            class="flex justify-end gap-1"
                        >
                            <Button
                                variant="ghost"
                                size="icon"
                                class="size-8"
                                :aria-label="`Ubah transaksi ${item.amount_formatted}`"
                                :disabled="processing"
                                @click="emit('edit', item)"
                            >
                                <Pencil class="size-4" />
                            </Button>
                            <Button
                                variant="ghost"
                                size="icon"
                                class="size-8 text-muted-foreground hover:text-destructive"
                                :aria-label="`Hapus transaksi ${item.amount_formatted}`"
                                :disabled="processing"
                                @click="emit('delete', item)"
                            >
                                <Trash2 class="size-4" />
                            </Button>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
