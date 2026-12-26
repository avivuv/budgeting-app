import {
    ArrowLeftRight,
    Bell,
    ChartPie,
    LayoutGrid,
    PiggyBank,
    Plus,
    Repeat,
    ScanLine,
    Settings,
    Shield,
    Target,
    Tags,
    Users,
    Wallet,
} from '@lucide/vue';
import type { Navigation } from '@/core/layouts/navigation';

/*
 * App menu: every entry is an SPA page (M4 done, docs/18 §4).
 */
const home = { title: 'Beranda', icon: LayoutGrid, to: { name: 'home' } };
const transactions = {
    title: 'Transaksi',
    icon: ArrowLeftRight,
    to: { name: 'transactions.index' },
};
const reports = {
    title: 'Laporan',
    icon: ChartPie,
    to: { name: 'reports.index' },
};

export const navigation: Navigation = {
    main: [
        {
            title: 'Super Admin',
            icon: Shield,
            to: { name: 'admin.families' },
            superAdmin: true,
        },
        home,
        transactions,
        {
            title: 'Scan struk',
            icon: ScanLine,
            to: { name: 'receipts.index' },
        },
        reports,
        {
            title: 'Budget',
            icon: PiggyBank,
            to: { name: 'budgets.index' },
        },
        {
            title: 'Berulang',
            icon: Repeat,
            to: { name: 'recurring.index' },
        },
        {
            title: 'Tabungan',
            icon: Target,
            to: { name: 'savings.index' },
        },
        { title: 'Dompet', icon: Wallet, to: { name: 'wallets.index' } },
        {
            title: 'Kategori',
            icon: Tags,
            to: { name: 'categories.index' },
        },
        { title: 'Anggota', icon: Users, to: { name: 'members.index' } },
    ],
    bottom: { left: [home, transactions], right: [reports] },
    create: {
        title: 'Catat transaksi',
        icon: Plus,
        to: { name: 'transactions.create' },
        requires: 'write',
    },
    notifications: {
        title: 'Notifikasi',
        icon: Bell,
        to: { name: 'notifications.index' },
    },
    settings: {
        title: 'Pengaturan',
        icon: Settings,
        to: { name: 'settings.profile' },
    },
    createFamily: {
        title: 'Buat keluarga baru',
        icon: Plus,
        to: { name: 'onboarding' },
    },
};
