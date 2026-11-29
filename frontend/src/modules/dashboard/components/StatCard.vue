<script setup lang="ts">
import { computed } from 'vue';
import type { Component } from 'vue';
import type { RouteLocationRaw } from 'vue-router';
import { RouterLink } from 'vue-router';
import { ArrowDownRight, ArrowUpRight } from '@lucide/vue';
import { Card } from '@/core/components/ui/card';
import { formatPercent } from '@/core/lib/money';
import type { Stat } from '../api';

/*
 * One summary figure: the amount as formatted by the server and the change
 * against the previous period (BR-A05: null = "Baru"). For expenses a rise
 * is bad, so the arrow colour flips.
 */
const props = defineProps<{
    title: string;
    stat: Stat;
    icon: Component;
    /** Colour of the value: income green, expense red (docs/14 §1.2). */
    tone?: 'income' | 'expense' | 'default';
    /** True when a higher value is bad (expenses). */
    lowerIsBetter?: boolean;
    /** Drill-down to the transactions behind the number. */
    to?: RouteLocationRaw;
}>();

const trend = computed(() => {
    const change = props.stat.change;

    if (change === null || change === 0) {
        return { icon: null, class: 'text-muted-foreground' };
    }

    const good = props.lowerIsBetter ? change < 0 : change > 0;

    return {
        icon: change > 0 ? ArrowUpRight : ArrowDownRight,
        class: good ? 'text-income' : 'text-expense',
    };
});

const valueClass = computed(
    () =>
        ({
            income: 'text-income',
            expense: 'text-expense',
            default: 'text-foreground',
        })[props.tone ?? 'default'],
);
</script>

<template>
    <Card class="gap-0 rounded-2xl p-4 shadow-sm md:p-5">
        <component
            :is="to ? RouterLink : 'div'"
            :to="to"
            class="flex flex-col gap-3 rounded-xl focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        >
            <div class="flex items-center gap-2">
                <span
                    class="flex size-9 items-center justify-center rounded-full bg-primary-soft text-primary"
                >
                    <component :is="icon" class="size-5" />
                </span>
                <span class="text-sm font-medium text-muted-foreground">
                    {{ title }}
                </span>
            </div>
            <p
                class="text-xl font-bold tracking-tight tabular-nums md:text-2xl"
                :class="valueClass"
                data-test="summary-amount"
            >
                {{ stat.formatted }}
            </p>
            <p class="flex items-center gap-1 text-xs" :class="trend.class">
                <component :is="trend.icon" v-if="trend.icon" class="size-4" />
                <span class="font-semibold">{{
                    formatPercent(stat.change)
                }}</span>
                <span class="text-muted-foreground">vs periode lalu</span>
            </p>
        </component>
    </Card>
</template>
