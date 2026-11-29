<script setup lang="ts">
import { PartyPopper, Target } from '@lucide/vue';
import { formatPercent } from '@/core/lib/money';
import type { Widgets } from '../api';
import { barWidth } from '../widgets';

/* One saving goal with its progress (BR-K01, BR-K03); numbers from the server. */
defineProps<{
    goal: Widgets['goals'][number];
}>();
</script>

<template>
    <div class="flex flex-col gap-2">
        <div class="flex items-start gap-3">
            <span
                class="flex size-9 shrink-0 items-center justify-center rounded-full"
                :class="
                    goal.achieved
                        ? 'bg-income/15 text-income'
                        : 'bg-primary-soft text-primary'
                "
            >
                <component
                    :is="goal.achieved ? PartyPopper : Target"
                    class="size-4"
                />
            </span>
            <div class="min-w-0 flex-1">
                <p class="truncate font-medium">{{ goal.name }}</p>
                <p class="text-xs text-muted-foreground tabular-nums">
                    {{ goal.progress_formatted }} /
                    {{ goal.target_formatted }} ·
                    {{ formatPercent(goal.percentage) }}
                </p>
            </div>
        </div>
        <div
            class="h-2 overflow-hidden rounded-full bg-muted"
            role="progressbar"
            :aria-valuenow="goal.percentage ?? 0"
            aria-valuemin="0"
            aria-valuemax="100"
            :aria-label="`Tujuan ${goal.name}`"
        >
            <div
                class="h-full rounded-full"
                :class="goal.achieved ? 'bg-income' : 'bg-primary'"
                :style="{ width: `${barWidth(goal.percentage)}%` }"
            />
        </div>
    </div>
</template>
