<script setup lang="ts">
import { formatPercent } from '@/core/lib/money';
import type { ReportRows } from '../api';
import ReportTable from './ReportTable.vue';

/*
 * Members, wallets, merchants and tags: tables only.
 */
defineProps<{
    tab: 'members' | 'wallets' | 'merchants' | 'tags';
    rows: unknown;
}>();

// `rows` matches `tab` (the API sends one shape per report).
const members = (rows: unknown) => rows as ReportRows['members'];
const wallets = (rows: unknown) => rows as ReportRows['wallets'];
const ranked = (rows: unknown) => rows as ReportRows['tags'];
</script>

<template>
    <ReportTable
        v-if="tab === 'members'"
        caption="Per anggota"
        :headings="[
            'Anggota',
            'Pemasukan',
            'Pengeluaran',
            'Porsi pengeluaran',
            'Transaksi',
        ]"
        :numeric="[1, 2, 3, 4]"
    >
        <tr v-for="row in members(rows)" :key="row.user_id ?? 0">
            <td class="px-3 py-2 font-medium">{{ row.name }}</td>
            <td class="px-3 py-2 text-right text-income">
                {{ row.income.formatted }}
            </td>
            <td class="px-3 py-2 text-right text-expense">
                {{ row.expense.formatted }}
            </td>
            <td class="px-3 py-2 text-right">
                {{ formatPercent(row.expense_share) }}
            </td>
            <td class="px-3 py-2 text-right">{{ row.count }}</td>
        </tr>
    </ReportTable>

    <ReportTable
        v-else-if="tab === 'wallets'"
        caption="Mutasi per dompet"
        :headings="[
            'Dompet',
            'Saldo awal',
            'Masuk',
            'Keluar',
            'Transfer masuk',
            'Transfer keluar',
            'Saldo akhir',
        ]"
        :numeric="[1, 2, 3, 4, 5, 6]"
    >
        <tr v-for="row in wallets(rows)" :key="row.id">
            <td class="px-3 py-2 font-medium whitespace-nowrap">
                {{ row.name }}
                <span class="block text-xs text-muted-foreground">
                    {{ row.type_label
                    }}{{ row.is_archived ? ' · diarsipkan' : '' }}
                </span>
            </td>
            <td class="px-3 py-2 text-right">{{ row.opening.formatted }}</td>
            <td class="px-3 py-2 text-right text-income">
                {{ row.income.formatted }}
            </td>
            <td class="px-3 py-2 text-right text-expense">
                {{ row.expense.formatted }}
            </td>
            <td class="px-3 py-2 text-right">
                {{ row.transfer_in.formatted }}
            </td>
            <td class="px-3 py-2 text-right">
                {{ row.transfer_out.formatted }}
            </td>
            <td class="px-3 py-2 text-right font-semibold">
                {{ row.closing.formatted }}
            </td>
        </tr>
    </ReportTable>

    <ReportTable
        v-else
        :caption="tab === 'tags' ? 'Per tag' : 'Per merchant'"
        :headings="[
            tab === 'tags' ? 'Tag' : 'Merchant / catatan',
            'Nominal',
            'Porsi',
            'Transaksi',
        ]"
        :numeric="[1, 2, 3]"
    >
        <tr v-for="row in ranked(rows)" :key="row.name">
            <td class="px-3 py-2 font-medium">
                {{ tab === 'tags' ? `#${row.name}` : row.name }}
            </td>
            <td class="px-3 py-2 text-right">{{ row.amount.formatted }}</td>
            <td class="px-3 py-2 text-right">{{ formatPercent(row.share) }}</td>
            <td class="px-3 py-2 text-right">{{ row.count }}</td>
        </tr>
    </ReportTable>
</template>
