<script setup lang="ts">
import type ApexCharts from 'apexcharts';
import type { ApexOptions } from 'apexcharts';
import { onBeforeUnmount, onMounted, ref, shallowRef, watch } from 'vue';
import { cssVar, onThemeChange } from '@/core/lib/theme';

/*
 * Thin ApexCharts wrapper (docs/14 §1.4): loads the library lazily, takes
 * its colours from the theme tokens and re-renders when light/dark mode
 * changes. Charts only draw what the API sends; nothing is computed here.
 */
const props = withDefaults(
    defineProps<{
        type: NonNullable<ApexOptions['chart']>['type'];
        series: ApexOptions['series'];
        options?: ApexOptions;
        height?: number;
        /** Describes the chart for screen readers. */
        label: string;
    }>(),
    { options: () => ({}), height: 260 },
);

const el = ref<HTMLDivElement | null>(null);
const chart = shallowRef<ApexCharts | null>(null);

function themed(): ApexOptions {
    const dark = document.documentElement.classList.contains('dark');
    const muted = cssVar('muted-foreground');

    return {
        ...props.options,
        series: props.series,
        chart: {
            fontFamily: 'inherit',
            foreColor: muted,
            background: 'transparent',
            toolbar: { show: false },
            zoom: { enabled: false },
            animations: { speed: 300 },
            parentHeightOffset: 0,
            ...props.options.chart,
            type: props.type,
            height: props.height,
        },
        grid: {
            borderColor: cssVar('border'),
            strokeDashArray: 4,
            ...props.options.grid,
        },
        legend: {
            labels: { colors: muted },
            ...props.options.legend,
        },
        tooltip: {
            theme: dark ? 'dark' : 'light',
            ...props.options.tooltip,
        },
        theme: { mode: dark ? 'dark' : 'light' },
    };
}

// Set on unmount: the library loads asynchronously, and rendering into an
// element that left the page throws "Element not found".
let disposed = false;

async function render(): Promise<void> {
    const { default: Apex } = await import('apexcharts');

    if (disposed || !el.value?.isConnected) {
        return;
    }

    chart.value?.destroy();
    chart.value = new Apex(el.value, themed());
    await chart.value.render().catch(() => {
        // Unmounted while animating; nothing left to draw into.
    });
}

let stopWatchingTheme = (): void => {};

onMounted(() => {
    void render();
    stopWatchingTheme = onThemeChange(() => void render());
});

watch(
    () => [props.series, props.options],
    () => {
        if (!disposed) {
            void chart.value?.updateOptions(themed());
        }
    },
    { deep: true },
);

onBeforeUnmount(() => {
    disposed = true;
    stopWatchingTheme();
    chart.value?.destroy();
    chart.value = null;
});
</script>

<template>
    <div
        ref="el"
        role="img"
        :aria-label="label"
        :style="{ minHeight: `${height}px` }"
    />
</template>
