<script setup lang="ts">
import { computed } from 'vue';
import { formatMoneyShort, formatPercent } from '@/core/lib/money';
import type { Budget } from '../api';
import { STATUS_TONE, barWidth } from '../constants';

/*
 * One budget: "650 rb / 800 rb · 81,3%" with a bar coloured by status
 * (BR-F04, docs/14 §4). Every number comes from the server.
 */
const props = defineProps<{
    budget: Budget;
    /** Show status, remainder and daily allowance under the bar. */
    detailed?: boolean;
}>();

const tone = computed(() => STATUS_TONE[props.budget.status]);
</script>

<template>
    <div class="flex flex-col gap-1.5" :data-test="`budget-${budget.id}`">
        <div class="flex items-baseline justify-between gap-2 text-sm">
            <span class="truncate font-medium">
                <span
                    v-if="budget.category.is_sub_category"
                    class="text-muted-foreground"
                    >↳
                </span>
                {{ budget.category.name }}
            </span>
            <span class="shrink-0 text-xs text-muted-foreground tabular-nums">
                {{ formatMoneyShort(budget.spent) }} /
                {{ formatMoneyShort(budget.amount) }} ·
                <span
                    class="font-semibold"
                    :class="tone.text"
                    data-test="budget-percentage"
                    >{{ formatPercent(budget.percentage) }}</span
                >
            </span>
        </div>
        <div
            class="h-2 overflow-hidden rounded-full bg-muted"
            role="progressbar"
            :aria-valuenow="budget.percentage ?? 0"
            aria-valuemin="0"
            aria-valuemax="100"
            :aria-label="`${budget.category.name}: ${budget.status_label}`"
        >
            <div
                class="h-full rounded-full transition-[width]"
                :class="tone.bar"
                :style="{ width: `${barWidth(budget.percentage)}%` }"
            />
        </div>
        <p
            v-if="detailed"
            class="flex justify-between gap-2 text-xs text-muted-foreground"
        >
            <span>
                <span :class="tone.text" data-test="budget-status">{{
                    budget.status_label
                }}</span>
                · sisa
                <span
                    class="tabular-nums"
                    :class="budget.remaining < 0 ? 'text-expense' : ''"
                    data-test="budget-remaining"
                    >{{ budget.remaining_formatted }}</span
                >
            </span>
            <span
                v-if="budget.daily_allowance > 0"
                class="tabular-nums"
                data-test="budget-daily"
            >
                {{ budget.daily_allowance_formatted }}/hari
            </span>
        </p>
    </div>
</template>
