<script setup lang="ts">
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import type { RouteLocationRaw } from 'vue-router';
import BaseChart from '@/core/components/charts/BaseChart.vue';
import { formatMoney, formatPercent } from '@/core/lib/money';
import { chartPalette } from '@/core/lib/theme';
import type { Widgets } from '../api';
import EmptyChart from './EmptyChart.vue';

type Slice = Widgets['categories'][number];

/*
 * Spending per parent category (sub-categories included, BR-E04); each
 * row opens its transactions.
 */
const props = defineProps<{
    slices: Slice[];
    linkFor: (slice: Slice) => RouteLocationRaw;
}>();

// The category's own colour wins; otherwise the palette, in order (docs/14 §1.4).
const colors = computed(() => {
    const palette = chartPalette();

    return props.slices.map(
        (slice, i) => slice.color ?? palette[i % palette.length],
    );
});

const options = computed(() => ({
    labels: props.slices.map((slice) => slice.name),
    colors: colors.value,
    legend: { show: false },
    dataLabels: { enabled: false },
    stroke: { width: 0 },
    plotOptions: { pie: { donut: { size: '68%' } } },
    tooltip: { y: { formatter: (v: number) => formatMoney(v) } },
}));
</script>

<template>
    <EmptyChart v-if="slices.length === 0" text="Belum ada pengeluaran." />
    <div v-else class="grid items-center gap-4 sm:grid-cols-[200px_1fr]">
        <BaseChart
            type="donut"
            :series="slices.map((slice) => slice.amount)"
            :options="options"
            :height="200"
            label="Grafik donat pengeluaran per kategori"
        />
        <ul class="flex flex-col gap-1">
            <li v-for="(slice, i) in slices" :key="slice.category_id">
                <RouterLink
                    :to="linkFor(slice)"
                    class="flex min-h-11 items-center gap-2 rounded-lg px-2 text-sm hover:bg-muted"
                >
                    <span
                        class="size-2.5 shrink-0 rounded-full"
                        :style="{ backgroundColor: colors[i] }"
                    />
                    <span class="min-w-0 flex-1 truncate">{{
                        slice.name
                    }}</span>
                    <span class="tabular-nums">{{ slice.formatted }}</span>
                    <span
                        class="w-12 text-right text-xs text-muted-foreground tabular-nums"
                    >
                        {{ formatPercent(slice.percentage) }}
                    </span>
                </RouterLink>
            </li>
        </ul>
    </div>
</template>
