<script setup lang="ts">
import { computed } from 'vue';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import SearchableSelect from '@/core/components/form/SearchableSelect.vue';
import { Button } from '@/core/components/ui/button';
import { Label } from '@/core/components/ui/label';
import type { Wallet } from '@/modules/wallets';
import type { DashboardFilters, MemberOption, Period } from '../api';

/*
 * Period navigation (no further than the current period, BR-D03) and the
 * wallet / member filter. Wallets and members are master data, so both
 * are searchable (docs/15 §8).
 */
const props = defineProps<{
    period: Period | null;
    filters: DashboardFilters;
    wallets: Wallet[];
    members: MemberOption[];
}>();

const emit = defineEmits<{
    change: [filters: DashboardFilters];
}>();

const walletOptions = computed(() =>
    props.wallets.map((wallet) => ({
        value: wallet.id,
        label: wallet.is_archived ? `${wallet.name} (diarsipkan)` : wallet.name,
    })),
);

const memberOptions = computed(() =>
    props.members.map((member) => ({ value: member.id, label: member.name })),
);

// The select reports '' when it is left empty or loses focus.
function asId(value: unknown): number | null {
    return typeof value === 'number' ? value : null;
}

function set(patch: Partial<DashboardFilters>): void {
    emit('change', { ...props.filters, ...patch });
}
</script>

<template>
    <div
        class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between"
    >
        <div class="flex items-center gap-1">
            <Button
                variant="ghost"
                size="icon"
                class="size-11"
                aria-label="Periode sebelumnya"
                :disabled="!period"
                @click="set({ period: period?.previous_key ?? null })"
            >
                <ChevronLeft class="size-5" />
            </Button>
            <div class="min-w-36 text-center">
                <p class="font-semibold" data-test="period-label">
                    {{ period?.label ?? '…' }}
                </p>
                <p class="text-xs text-muted-foreground">
                    {{ period?.range }}
                </p>
            </div>
            <Button
                variant="ghost"
                size="icon"
                class="size-11"
                aria-label="Periode berikutnya"
                :disabled="!period?.next_key"
                @click="set({ period: period?.next_key ?? null })"
            >
                <ChevronRight class="size-5" />
            </Button>
            <Button
                v-if="period && !period.is_current"
                variant="link"
                size="sm"
                @click="set({ period: null })"
            >
                Periode ini
            </Button>
        </div>

        <div class="grid grid-cols-2 gap-2 md:w-md">
            <div>
                <Label for="dashboard-wallet" class="sr-only"
                    >Filter dompet</Label
                >
                <SearchableSelect
                    id="dashboard-wallet"
                    :model-value="filters.wallet_id"
                    :options="walletOptions"
                    placeholder="Semua dompet"
                    clearable
                    @update:model-value="set({ wallet_id: asId($event) })"
                />
            </div>
            <div>
                <Label for="dashboard-member" class="sr-only"
                    >Filter anggota</Label
                >
                <SearchableSelect
                    id="dashboard-member"
                    :model-value="filters.user_id"
                    :options="memberOptions"
                    placeholder="Semua anggota"
                    clearable
                    @update:model-value="set({ user_id: asId($event) })"
                />
            </div>
        </div>
    </div>
</template>
