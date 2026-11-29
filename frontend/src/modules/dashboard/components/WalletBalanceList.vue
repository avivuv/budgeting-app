<script setup lang="ts">
import { WALLET_ICONS } from '@/modules/wallets';
import type { Widgets } from '../api';

/* Balance of each wallet at the end of the period (BR-C01, BR-C06). */
defineProps<{
    wallets: Widgets['wallets'];
}>();
</script>

<template>
    <ul class="flex flex-col divide-y">
        <li
            v-for="wallet in wallets"
            :key="wallet.id"
            class="flex items-center gap-3 py-2.5"
        >
            <span
                class="flex size-9 shrink-0 items-center justify-center rounded-full bg-primary-soft text-primary"
            >
                <component :is="WALLET_ICONS[wallet.type]" class="size-4" />
            </span>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-medium">{{ wallet.name }}</p>
                <p class="text-xs text-muted-foreground">
                    {{ wallet.type_label }}
                </p>
            </div>
            <span
                class="text-sm font-semibold tabular-nums"
                :class="wallet.balance < 0 ? 'text-expense' : ''"
                :data-test="`wallet-balance-${wallet.id}`"
            >
                {{ wallet.balance_formatted }}
            </span>
        </li>
    </ul>
</template>
