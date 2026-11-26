import { ArrowDownLeft, ArrowLeftRight, ArrowUpRight } from '@lucide/vue';
import type { Component } from 'vue';
import type { Transaction, TransactionType } from './api';

/** Icon, colour token and sign per type (docs/14 §1.2). */
export const TYPE_STYLE: Record<
    TransactionType,
    { icon: Component; color: string; bg: string; sign: string }
> = {
    expense: {
        icon: ArrowUpRight,
        color: 'text-expense',
        bg: 'bg-expense/10',
        sign: '−',
    },
    income: {
        icon: ArrowDownLeft,
        color: 'text-income',
        bg: 'bg-income/10',
        sign: '+',
    },
    transfer: {
        icon: ArrowLeftRight,
        color: 'text-transfer',
        bg: 'bg-transfer/10',
        sign: '',
    },
};

/** Channel a transaction came from (BR-B07). */
export const SOURCE_LABEL: Record<Transaction['source'], string> = {
    web: 'Web',
    api: 'API',
    telegram: 'Telegram',
    receipt: 'Struk',
    recurring: 'Berulang',
};

export const TYPE_OPTIONS: { value: TransactionType; label: string }[] = [
    { value: 'expense', label: 'Pengeluaran' },
    { value: 'income', label: 'Pemasukan' },
    { value: 'transfer', label: 'Transfer' },
];

/** Today in the family's timezone (BR-D03); the form's max date. */
export function todayIn(timezone: string | undefined): string {
    if (!timezone) {
        return new Date().toISOString().slice(0, 10);
    }

    // en-CA renders as YYYY-MM-DD.
    return new Intl.DateTimeFormat('en-CA', {
        timeZone: timezone,
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    }).format(new Date());
}

/** "2026-10-31" → "31 Okt 2026" (server sends the same for previews). */
export function formatDate(iso: string): string {
    const date = new Date(`${iso}T00:00:00`);

    return new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    }).format(date);
}

/** Group the loaded rows by date, head first, for the phone day cards. */
export function groupByDate(
    items: Transaction[],
): { date: string; label: string; items: Transaction[] }[] {
    const groups = new Map<
        string,
        { date: string; label: string; items: Transaction[] }
    >();

    for (const item of items) {
        let group = groups.get(item.date);

        if (!group) {
            group = {
                date: item.date,
                label: formatDate(item.date),
                items: [],
            };
            groups.set(item.date, group);
        }

        group.items.push(item);
    }

    return [...groups.values()];
}
