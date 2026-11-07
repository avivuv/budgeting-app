<script setup lang="ts">
import { PartyPopper, Target } from '@lucide/vue';
import { formatPercent } from '@/core/lib/money';
import type { SavingGoal } from '../api';

/* One goal with its progress (BR-K01, K03, K04). Numbers from the server. */
defineProps<{
    goal: SavingGoal;
    compact?: boolean;
}>();

defineSlots<{
    actions?: () => unknown;
}>();
</script>

<template>
    <div class="flex flex-col gap-2" data-test="saving-goal">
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
            <slot name="actions" />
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
                :style="{ width: `${Math.min(goal.percentage ?? 0, 100)}%` }"
            />
        </div>
        <p v-if="!compact" class="text-xs text-muted-foreground">
            <template v-if="goal.achieved">Tercapai 🎉</template>
            <template v-else>
                Kurang {{ goal.remaining_formatted }}
                <template v-if="goal.monthly_needed_formatted">
                    · {{ goal.monthly_needed_formatted }}/bulan sampai
                    {{ goal.deadline_formatted }}
                </template>
            </template>
            <template v-if="goal.wallet_name">
                · mengikuti saldo {{ goal.wallet_name }}</template
            >
        </p>
    </div>
</template>
