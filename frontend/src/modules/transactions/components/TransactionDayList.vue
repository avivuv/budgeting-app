<script setup lang="ts">
import { computed } from 'vue';
import { Card } from '@/core/components/ui/card';
import type { DailyTotals, Transaction } from '../api';
import { groupByDate } from '../constants';
import TransactionItem from './TransactionItem.vue';

/*
 * Phone renderer (docs/15 §7): cards grouped per date with the day's
 * subtotal. Subtotals come from the server for the whole filter, not from the
 * loaded rows (INV-06).
 */
const props = defineProps<{
    items: Transaction[];
    daily: DailyTotals;
}>();

const groups = computed(() => groupByDate(props.items));
</script>

<template>
    <div class="flex flex-col gap-4">
        <section
            v-for="group in groups"
            :key="group.date"
            class="flex flex-col gap-2"
            :data-test="`day-${group.date}`"
        >
            <header
                class="flex items-baseline justify-between gap-2 px-1 text-xs"
            >
                <h2 class="font-semibold text-muted-foreground">
                    {{ group.label }}
                </h2>
                <p v-if="daily[group.date]" class="tabular-nums">
                    <span v-if="daily[group.date].income" class="text-income"
                        >+{{ daily[group.date].income_formatted }}</span
                    >
                    <span
                        v-if="
                            daily[group.date].income &&
                            daily[group.date].expense
                        "
                        class="text-muted-foreground"
                    >
                        ·
                    </span>
                    <span v-if="daily[group.date].expense" class="text-expense"
                        >−{{ daily[group.date].expense_formatted }}</span
                    >
                </p>
            </header>
            <Card class="gap-0 divide-y overflow-hidden rounded-2xl py-0">
                <TransactionItem
                    v-for="item in group.items"
                    :key="item.id"
                    :item="item"
                />
            </Card>
        </section>
    </div>
</template>
