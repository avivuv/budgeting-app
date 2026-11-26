<script setup lang="ts">
import { Badge } from '@/core/components/ui/badge';
import type { Transaction } from '../api';
import { TYPE_STYLE } from '../constants';

/*
 * One transaction row, used by the desktop table and the phone cards. The
 * sign and colour come from the type, so income/expense stay readable
 * without relying on colour alone (docs/14 §1.2).
 */
defineProps<{
    item: Transaction;
    /** Show the date in the subtitle (lists not grouped by date). */
    showDate?: boolean;
}>();
</script>

<template>
    <div class="flex items-center gap-3 px-4 py-3">
        <div
            class="flex size-10 shrink-0 items-center justify-center rounded-full"
            :class="[TYPE_STYLE[item.type].bg, TYPE_STYLE[item.type].color]"
        >
            <component :is="TYPE_STYLE[item.type].icon" class="size-5" />
        </div>

        <div class="min-w-0 flex-1">
            <p class="truncate font-medium" data-test="item-title">
                <template v-if="item.type === 'transfer'">
                    {{ item.wallet?.name }} → {{ item.to_wallet?.name }}
                </template>
                <template v-else>{{
                    item.category?.name ?? 'Tanpa kategori'
                }}</template>
            </p>
            <p class="truncate text-xs text-muted-foreground">
                <span v-if="showDate">{{ item.date }} · </span>
                <span v-if="item.note">{{ item.note }} · </span>
                <span v-if="item.type !== 'transfer'"
                    >{{ item.wallet?.name }} ·
                </span>
                {{ item.created_by?.name ?? 'Mantan anggota' }}
            </p>
            <div v-if="item.tags?.length" class="mt-1 flex flex-wrap gap-1">
                <Badge
                    v-for="tag in item.tags"
                    :key="tag"
                    variant="secondary"
                    class="text-[10px]"
                >
                    #{{ tag }}
                </Badge>
            </div>
        </div>

        <p
            class="shrink-0 text-right font-semibold tabular-nums"
            :class="TYPE_STYLE[item.type].color"
            data-test="item-amount"
        >
            {{ TYPE_STYLE[item.type].sign }}{{ item.amount_formatted }}
        </p>

        <slot name="actions" />
    </div>
</template>
