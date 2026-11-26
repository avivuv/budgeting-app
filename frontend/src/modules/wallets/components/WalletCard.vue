<script setup lang="ts">
import type { Component } from 'vue';
import {
    Archive,
    ArchiveRestore,
    MoreVertical,
    Pencil,
    Trash2,
} from '@lucide/vue';
import { Badge } from '@/core/components/ui/badge';
import { Button } from '@/core/components/ui/button';
import { Card, CardContent } from '@/core/components/ui/card';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/core/components/ui/dropdown-menu';
import type { Wallet } from '../api';
import { WALLET_ICONS } from '../constants';

/*
 * One wallet with the balance the server computed (BR-C01). A negative
 * balance (credit card bill, BR-C06) is shown in the expense colour but also
 * keeps its minus sign, so colour is not the only cue (docs/14 §1.2).
 */
defineProps<{
    wallet: Wallet;
    canManage: boolean;
}>();

const emit = defineEmits<{
    edit: [wallet: Wallet];
    archive: [wallet: Wallet, archived: boolean];
    remove: [wallet: Wallet];
}>();

function iconOf(type: Wallet['type']): Component {
    return WALLET_ICONS[type];
}
</script>

<template>
    <Card :class="wallet.is_archived ? 'opacity-70' : ''">
        <CardContent class="flex items-center gap-3 py-1">
            <div
                v-if="!wallet.is_archived"
                class="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary-soft text-primary"
            >
                <component :is="iconOf(wallet.type)" class="size-5" />
            </div>

            <div class="min-w-0 flex-1">
                <p
                    class="truncate"
                    :class="
                        wallet.is_archived ? 'font-medium' : 'font-semibold'
                    "
                    :data-test="`wallet-name-${wallet.id}`"
                >
                    {{ wallet.name }}
                </p>
                <Badge v-if="wallet.is_archived" variant="secondary">
                    Diarsipkan
                </Badge>
                <p v-else class="text-xs text-muted-foreground">
                    {{ wallet.type_label }}
                </p>
            </div>

            <p
                class="font-semibold tabular-nums"
                :class="(wallet.balance ?? 0) < 0 ? 'text-expense' : ''"
                :data-test="`wallet-balance-${wallet.id}`"
            >
                {{ wallet.balance_formatted }}
            </p>

            <template v-if="canManage">
                <Button
                    v-if="wallet.is_archived"
                    variant="ghost"
                    size="icon"
                    class="size-8"
                    :aria-label="`Aktifkan dompet ${wallet.name}`"
                    @click="emit('archive', wallet, false)"
                >
                    <ArchiveRestore class="size-4" />
                </Button>

                <DropdownMenu v-else>
                    <DropdownMenuTrigger as-child>
                        <Button
                            variant="ghost"
                            size="icon"
                            class="size-8"
                            :aria-label="`Aksi dompet ${wallet.name}`"
                        >
                            <MoreVertical class="size-4" />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end">
                        <DropdownMenuItem @click="emit('edit', wallet)">
                            <Pencil class="size-4" /> Ubah
                        </DropdownMenuItem>
                        <DropdownMenuItem
                            @click="emit('archive', wallet, true)"
                        >
                            <Archive class="size-4" /> Arsipkan
                        </DropdownMenuItem>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem
                            class="text-destructive"
                            @click="emit('remove', wallet)"
                        >
                            <Trash2 class="size-4" /> Hapus
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </template>
        </CardContent>
    </Card>
</template>
