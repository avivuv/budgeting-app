<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ArrowLeftRight,
    ChartPie,
    LayoutGrid,
    PiggyBank,
    ScanLine,
    Target,
    Tags,
    Users,
    Wallet,
} from '@lucide/vue';
import AppLogo from '@/components/AppLogo.vue';
import FamilySwitcher from '@/components/FamilySwitcher.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { index as reportsIndex } from '@/routes/reports';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Beranda',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Transaksi',
        // Transactions live in the SPA since M4 (docs/18 §4).
        href: '/app/transactions',
        reload: true,
        icon: ArrowLeftRight,
    },
    {
        title: 'Scan struk',
        // Receipt scanning lives in the SPA since M4 (docs/18 §4).
        href: '/app/receipts',
        reload: true,
        icon: ScanLine,
    },
    {
        title: 'Laporan',
        href: reportsIndex(),
        icon: ChartPie,
    },
    {
        title: 'Budget',
        // Budgets live in the SPA since M4 (docs/18 §4).
        href: '/app/budgets',
        reload: true,
        icon: PiggyBank,
    },
    {
        title: 'Tabungan',
        // Savings goals live in the SPA since M4 (docs/18 §4).
        href: '/app/savings',
        reload: true,
        icon: Target,
    },
    {
        title: 'Dompet',
        // Wallets live in the SPA since M4 (docs/18 §4): a full page load,
        // not an Inertia visit.
        href: '/app/wallets',
        reload: true,
        icon: Wallet,
    },
    {
        title: 'Kategori',
        // Categories live in the SPA since M4 (docs/18 §4).
        href: '/app/categories',
        reload: true,
        icon: Tags,
    },
    {
        title: 'Anggota',
        // Members live in the SPA since M4 (docs/18 §4).
        href: '/app/members',
        reload: true,
        icon: Users,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
            <FamilySwitcher />
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
