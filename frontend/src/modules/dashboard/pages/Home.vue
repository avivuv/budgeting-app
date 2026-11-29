<script setup lang="ts">
import { computed } from 'vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';
import { ArrowDownLeft, ArrowUpRight, Lightbulb, Scale } from '@lucide/vue';
import { Skeleton } from '@/core/components/ui/skeleton';
import { BudgetProgress } from '@/modules/budgets';
import { TransactionItem } from '@/modules/transactions';
import { useWallets } from '@/modules/wallets';
import { useMemberOptions, useSummary, useWidget } from '../api';
import type { DashboardFilters } from '../api';
import BalanceHeader from '../components/BalanceHeader.vue';
import CashflowChart from '../components/CashflowChart.vue';
import CategoryDonut from '../components/CategoryDonut.vue';
import DashboardCard from '../components/DashboardCard.vue';
import DashboardFilterBar from '../components/DashboardFilterBar.vue';
import GoalProgress from '../components/GoalProgress.vue';
import MemberBar from '../components/MemberBar.vue';
import StatCard from '../components/StatCard.vue';
import TrendChart from '../components/TrendChart.vue';
import WalletBalanceList from '../components/WalletBalanceList.vue';
import {
    filtersFromQuery,
    filtersToQuery,
    sameFilters,
    transactionsLink,
} from '../filters';
import { DASHBOARD_LIMITS } from '../widgets';

/*
 * Dashboard (M4, docs/07 §2): the summary first, then each widget as its
 * own request. Period and wallet/member filter live in the URL; every
 * number is computed by the server (INV-03).
 */
const route = useRoute();
const router = useRouter();

const filters = computed(() => filtersFromQuery(route.query));

/*
 * Only a real change on this page moves the URL: the selects also report
 * their (unchanged) value while options load or the page is left, and a
 * relative replace then would pull the user back from where they went.
 */
function applyFilters(next: DashboardFilters): void {
    if (route.name !== 'home' || sameFilters(next, filters.value)) {
        return;
    }

    void router.replace({ name: 'home', query: filtersToQuery(next) });
}

const summary = useSummary(filters);
// The summary first, then the widgets (each its own request).
const ready = computed(() => summary.isSuccess.value);
const insights = useWidget('insights', filters, ready);
const cashflow = useWidget('cashflow', filters, ready);
const categories = useWidget('categories', filters, ready);
const trend = useWidget('trend', filters, ready);
const members = useWidget('members', filters, ready);
const budgets = useWidget('budgets', filters, ready);
const goals = useWidget('goals', filters, ready);
const walletBalances = useWidget('wallets', filters, ready);
const recent = useWidget('recent', filters, ready);

const walletList = useWallets();
const memberList = useMemberOptions();

const period = computed(() => summary.data.value?.period ?? null);

function linkTo(extra: Parameters<typeof transactionsLink>[2] = {}) {
    return period.value
        ? transactionsLink(period.value, filters.value, extra)
        : { name: 'transactions.index' };
}
</script>

<template>
    <DashboardFilterBar
        :period="period"
        :filters="filters"
        :wallets="walletList.data.value?.wallets ?? []"
        :members="memberList.data.value ?? []"
        @change="applyFilters"
    />

    <div
        v-if="summary.isPending.value"
        class="grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,2fr)]"
    >
        <Skeleton class="h-44 rounded-2xl" />
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <Skeleton v-for="i in 3" :key="i" class="h-36 rounded-2xl" />
        </div>
    </div>

    <p
        v-else-if="summary.isError.value || !summary.data.value"
        class="text-sm text-destructive"
        data-test="summary-error"
    >
        Ringkasan tidak bisa dimuat. Coba muat ulang halaman.
    </p>

    <template v-else>
        <div
            class="grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,2fr)]"
        >
            <BalanceHeader
                :summary="summary.data.value.summary"
                :period-label="summary.data.value.period.label"
            />

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <StatCard
                    title="Pemasukan"
                    :stat="summary.data.value.summary.income"
                    :icon="ArrowDownLeft"
                    tone="income"
                    :to="linkTo({ type: 'income' })"
                />
                <StatCard
                    title="Pengeluaran"
                    :stat="summary.data.value.summary.expense"
                    :icon="ArrowUpRight"
                    tone="expense"
                    lower-is-better
                    :to="linkTo({ type: 'expense' })"
                />
                <StatCard
                    title="Selisih"
                    :stat="summary.data.value.summary.net"
                    :icon="Scale"
                />
            </div>
        </div>

        <Skeleton v-if="insights.isPending.value" class="h-14 rounded-2xl" />
        <ul
            v-else-if="insights.data.value?.length"
            class="flex flex-col gap-2 rounded-2xl border bg-primary-soft/40 p-4 text-sm"
            aria-label="Insight"
        >
            <li
                v-for="insight in insights.data.value"
                :key="insight"
                class="flex items-start gap-2"
            >
                <Lightbulb class="mt-0.5 size-4 shrink-0 text-primary" />
                {{ insight }}
            </li>
        </ul>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <DashboardCard
                title="Arus kas"
                description="Pemasukan vs pengeluaran 6 periode terakhir"
            >
                <Skeleton v-if="!cashflow.data.value" class="h-64 rounded-xl" />
                <CashflowChart v-else :points="cashflow.data.value" />
            </DashboardCard>

            <DashboardCard title="Pengeluaran per kategori">
                <Skeleton
                    v-if="!categories.data.value"
                    class="h-52 rounded-xl"
                />
                <CategoryDonut
                    v-else
                    :slices="categories.data.value"
                    :link-for="
                        (slice) =>
                            linkTo({
                                type: 'expense',
                                category_id: [slice.category_id],
                            })
                    "
                />
            </DashboardCard>

            <DashboardCard
                title="Tren pengeluaran harian"
                description="Kumulatif periode ini dibanding laju rata-rata periode lalu"
            >
                <Skeleton v-if="!trend.data.value" class="h-60 rounded-xl" />
                <TrendChart v-else :points="trend.data.value" />
            </DashboardCard>

            <DashboardCard title="Pengeluaran per anggota">
                <Skeleton v-if="!members.data.value" class="h-40 rounded-xl" />
                <MemberBar v-else :members="members.data.value" />
            </DashboardCard>
        </div>

        <div
            class="grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]"
        >
            <div class="flex flex-col gap-4">
                <DashboardCard title="Budget">
                    <template #action>
                        <RouterLink
                            :to="{
                                name: 'budgets.index',
                                query: {
                                    period: summary.data.value.period.key,
                                },
                            }"
                            class="text-sm font-medium text-primary"
                            >Atur</RouterLink
                        >
                    </template>
                    <Skeleton
                        v-if="!budgets.data.value"
                        class="h-32 rounded-xl"
                    />
                    <p
                        v-else-if="budgets.data.value.length === 0"
                        class="rounded-xl border border-dashed p-4 text-center text-sm text-muted-foreground"
                    >
                        Belum ada budget di periode ini.
                    </p>
                    <div v-else class="flex flex-col gap-4">
                        <BudgetProgress
                            v-for="budget in budgets.data.value.slice(
                                0,
                                DASHBOARD_LIMITS.budgets,
                            )"
                            :key="budget.id"
                            :budget="budget"
                        />
                    </div>
                </DashboardCard>

                <DashboardCard
                    v-if="goals.data.value?.length"
                    title="Tujuan tabungan"
                >
                    <template #action>
                        <!-- Savings is still an old page (M4): a full page load. -->
                        <a
                            href="/savings"
                            class="text-sm font-medium text-primary"
                            >Lihat</a
                        >
                    </template>
                    <div class="flex flex-col gap-4">
                        <GoalProgress
                            v-for="goal in goals.data.value.slice(
                                0,
                                DASHBOARD_LIMITS.goals,
                            )"
                            :key="goal.id"
                            :goal="goal"
                        />
                    </div>
                </DashboardCard>

                <DashboardCard title="Saldo dompet">
                    <template #action>
                        <RouterLink
                            :to="{ name: 'wallets.index' }"
                            class="text-sm font-medium text-primary"
                            >Kelola</RouterLink
                        >
                    </template>
                    <Skeleton
                        v-if="!walletBalances.data.value"
                        class="h-40 rounded-xl"
                    />
                    <WalletBalanceList
                        v-else
                        :wallets="walletBalances.data.value"
                    />
                </DashboardCard>
            </div>

            <DashboardCard title="Transaksi terbaru">
                <template #action>
                    <RouterLink
                        :to="{ name: 'transactions.index' }"
                        class="text-sm font-medium text-primary"
                        >Lihat semua</RouterLink
                    >
                </template>
                <Skeleton v-if="!recent.data.value" class="h-64 rounded-xl" />
                <p
                    v-else-if="recent.data.value.length === 0"
                    class="rounded-xl border border-dashed p-6 text-center text-sm text-muted-foreground"
                >
                    Belum ada transaksi. Coba catat "bensin 50rb".
                </p>
                <div v-else class="-mx-4 divide-y md:-mx-6">
                    <TransactionItem
                        v-for="item in recent.data.value"
                        :key="item.id"
                        :item="item"
                        show-date
                    />
                </div>
            </DashboardCard>
        </div>
    </template>
</template>
