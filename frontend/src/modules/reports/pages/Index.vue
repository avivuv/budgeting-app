<script setup lang="ts">
import { FileSpreadsheet, FileText } from '@lucide/vue';
import { computed } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import PageHeading from '@/core/components/common/PageHeading.vue';
import NativeSelect from '@/core/components/form/NativeSelect.vue';
import { Button } from '@/core/components/ui/button';
import { Input } from '@/core/components/ui/input';
import { Skeleton } from '@/core/components/ui/skeleton';
import { BudgetProgress } from '@/modules/budgets';
import { exportUrl, useReport } from '../api';
import type { ReportRows } from '../api';
import CashflowReport from '../components/CashflowReport.vue';
import CategoryReport from '../components/CategoryReport.vue';
import SimpleReports from '../components/SimpleReports.vue';
import YearlyHeatmap from '../components/YearlyHeatmap.vue';
import { filtersFromQuery, filtersToQuery } from '../filters';
import type { ReportFilters } from '../filters';

/*
 * Reports with their filter in the URL. Tabs, quick ranges, totals and
 * rows all come from GET /reports/{report}; downloads use the export
 * endpoint with the same filter (INV-03).
 */
const route = useRoute();
const router = useRouter();

const filters = computed(() => filtersFromQuery(route.query));
const report = useReport(filters);

const data = computed(() => report.data.value?.data ?? null);
const meta = computed(() => report.data.value?.meta ?? null);

/** The range actually shown (the server fills in the default). */
const shown = computed<ReportFilters>(() => ({
    ...filters.value,
    from: data.value?.from ?? filters.value.from,
    to: data.value?.to ?? filters.value.to,
    year: data.value?.year ?? filters.value.year,
    // Reports only ever split by expense or income.
    type: data.value?.type === 'income' ? 'income' : filters.value.type,
}));

function go(patch: Partial<ReportFilters>): void {
    void router.replace({
        name: 'reports.index',
        query: filtersToQuery({ ...shown.value, ...patch }),
    });
}

const years = computed(() => {
    const last = Number(meta.value?.presets[0]?.to.slice(0, 4)) || 2026;

    return Array.from({ length: 6 }, (_, i) => last - i);
});

const isRange = computed(
    () => filters.value.tab !== 'yearly' && filters.value.tab !== 'budget',
);

const empty = computed(
    () => Array.isArray(data.value?.rows) && data.value.rows.length === 0,
);

const rows = <T extends keyof ReportRows>(_tab: T): ReportRows[T] =>
    data.value?.rows as ReportRows[T];
</script>

<template>
    <PageHeading
        title="Laporan"
        :description="
            data
                ? data.tab === 'yearly'
                    ? `Tahun ${data.year}`
                    : data.range_label
                : undefined
        "
    >
        <template #actions>
            <Button variant="outline" as-child>
                <a
                    :href="exportUrl(shown, 'xlsx')"
                    download
                    data-test="export-xlsx"
                >
                    <FileSpreadsheet class="size-4" /> Excel
                </a>
            </Button>
            <Button variant="outline" as-child>
                <a
                    :href="exportUrl(shown, 'pdf')"
                    download
                    data-test="export-pdf"
                >
                    <FileText class="size-4" /> PDF
                </a>
            </Button>
        </template>
    </PageHeading>

    <nav
        class="-mx-4 overflow-x-auto px-4 md:mx-0 md:px-0"
        aria-label="Jenis laporan"
    >
        <ul class="flex w-max gap-1 rounded-xl bg-muted p-1">
            <li v-for="tab in meta?.tabs ?? []" :key="tab.value">
                <button
                    type="button"
                    class="min-h-9 rounded-lg px-3 text-sm font-medium whitespace-nowrap"
                    :class="
                        filters.tab === tab.value
                            ? 'bg-background text-primary shadow-sm'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                    :aria-current="
                        filters.tab === tab.value ? 'page' : undefined
                    "
                    @click="go({ tab: tab.value as ReportFilters['tab'] })"
                >
                    {{ tab.label }}
                </button>
            </li>
        </ul>
    </nav>

    <div v-if="meta" class="flex flex-wrap items-center gap-2">
        <NativeSelect
            v-if="filters.tab === 'yearly'"
            class="w-32"
            :model-value="shown.year ?? undefined"
            aria-label="Tahun"
            @update:model-value="go({ year: Number($event) })"
        >
            <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
        </NativeSelect>
        <template v-else>
            <Button
                v-for="preset in meta.presets"
                :key="preset.key"
                size="sm"
                :variant="
                    preset.from === shown.from && preset.to === shown.to
                        ? 'default'
                        : 'outline'
                "
                @click="go({ from: preset.from, to: preset.to })"
            >
                {{ preset.label }}
            </Button>
            <template v-if="isRange">
                <Input
                    type="date"
                    class="w-40"
                    :model-value="shown.from ?? ''"
                    aria-label="Dari tanggal"
                    @change="
                        go({ from: ($event.target as HTMLInputElement).value })
                    "
                />
                <Input
                    type="date"
                    class="w-40"
                    :model-value="shown.to ?? ''"
                    aria-label="Sampai tanggal"
                    @change="
                        go({ to: ($event.target as HTMLInputElement).value })
                    "
                />
            </template>
            <NativeSelect
                v-if="filters.tab === 'categories'"
                class="w-40"
                :model-value="shown.type ?? 'expense'"
                aria-label="Jenis kategori"
                @update:model-value="
                    go({ type: $event as 'income' | 'expense' })
                "
            >
                <option value="expense">Pengeluaran</option>
                <option value="income">Pemasukan</option>
            </NativeSelect>
        </template>
    </div>

    <p
        v-if="report.isError.value"
        class="rounded-2xl border border-dashed p-10 text-center text-sm text-destructive"
        role="alert"
    >
        {{ report.error.value?.message ?? 'Laporan belum bisa dimuat.' }}
    </p>

    <Skeleton v-else-if="!data" class="h-72 rounded-2xl" />

    <template v-else>
        <dl
            v-if="data.tab !== 'yearly'"
            class="grid grid-cols-3 gap-2 rounded-2xl border bg-muted/40 p-3 text-center text-xs sm:text-sm"
            data-test="report-totals"
        >
            <div>
                <dt class="text-muted-foreground">Pemasukan</dt>
                <dd class="font-semibold text-income tabular-nums">
                    +{{ data.totals.income.formatted }}
                </dd>
            </div>
            <div>
                <dt class="text-muted-foreground">Pengeluaran</dt>
                <dd class="font-semibold text-expense tabular-nums">
                    −{{ data.totals.expense.formatted }}
                </dd>
            </div>
            <div>
                <dt class="text-muted-foreground">Selisih</dt>
                <dd class="font-semibold tabular-nums">
                    {{ data.totals.net.formatted }}
                </dd>
            </div>
        </dl>

        <p
            v-if="empty"
            class="rounded-2xl border border-dashed p-10 text-center text-sm text-muted-foreground"
        >
            Tidak ada data pada rentang ini.
        </p>
        <CashflowReport
            v-else-if="data.tab === 'cashflow'"
            :rows="rows('cashflow')"
        />
        <CategoryReport
            v-else-if="data.tab === 'categories'"
            :rows="rows('categories')"
        />
        <YearlyHeatmap
            v-else-if="data.tab === 'yearly'"
            :report="rows('yearly')"
        />
        <div
            v-else-if="data.tab === 'budget'"
            class="flex flex-col gap-4 rounded-2xl border p-4 md:p-6"
        >
            <p v-if="data.budget_totals" class="text-sm text-muted-foreground">
                Terpakai {{ data.budget_totals.spent_formatted }} dari
                {{ data.budget_totals.amount_formatted }} · sisa
                {{ data.budget_totals.remaining_formatted }}
            </p>
            <BudgetProgress
                v-for="item in rows('budget')"
                :key="item.id"
                :budget="item"
                detailed
            />
        </div>
        <SimpleReports v-else :tab="data.tab" :rows="data.rows" />
    </template>
</template>
