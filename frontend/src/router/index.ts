import { createRouter, createWebHistory } from 'vue-router';
import type { RouteRecordRaw } from 'vue-router';
import { APP_BASE } from '@/core/lib/paths';
import { useSession } from '@/core/stores/session';
import { authRoutes } from '@/modules/auth';
import { adminRoutes } from '@/modules/admin';
import { budgetRoutes } from '@/modules/budgets';
import { categoryRoutes } from '@/modules/categories';
import { dashboardRoutes } from '@/modules/dashboard';
import { familyRoutes } from '@/modules/family';
import { notificationRoutes } from '@/modules/notifications';
import { onboardingRoutes } from '@/modules/onboarding';
import { receiptRoutes } from '@/modules/receipts';
import { recurringRoutes } from '@/modules/recurring';
import { reportRoutes } from '@/modules/reports';
import { savingRoutes } from '@/modules/savings';
import { settingsRoutes } from '@/modules/settings';
import { transactionRoutes } from '@/modules/transactions';
import { walletRoutes } from '@/modules/wallets';
import { decide } from './guards';

declare module 'vue-router' {
    interface RouteMeta {
        layout?: 'app' | 'auth';
        title?: string;
        description?: string;
        public?: boolean;
        guest?: boolean;
        verified?: boolean;
        family?: boolean;
        superAdmin?: boolean;
    }
}

const routes: RouteRecordRaw[] = [
    ...adminRoutes,
    ...authRoutes,
    ...onboardingRoutes,
    ...dashboardRoutes,
    ...walletRoutes,
    ...categoryRoutes,
    ...transactionRoutes,
    ...budgetRoutes,
    ...recurringRoutes,
    ...savingRoutes,
    ...receiptRoutes,
    ...familyRoutes,
    ...notificationRoutes,
    ...settingsRoutes,
    ...reportRoutes,
    // Home of the old server-rendered pages: bookmarks and installed apps.
    { path: '/dashboard', redirect: '/' },
    {
        path: '/:pathMatch(.*)*',
        name: 'not-found',
        component: () => import('./NotFound.vue'),
        meta: {
            public: true,
            layout: 'auth',
            title: 'Halaman tidak ditemukan',
        },
    },
];

export const router = createRouter({
    history: createWebHistory(APP_BASE),
    routes,
    scrollBehavior: (_to, _from, saved) => saved ?? { top: 0 },
});

router.beforeEach(async (to) => {
    const session = useSession();

    if (!session.loaded) {
        await session.load();
    }

    return decide(
        to.meta,
        {
            authenticated: session.isAuthenticated,
            emailVerified: session.user?.email_verified ?? false,
            hasFamily: session.currentFamilyId !== null,
            superAdmin: session.user?.is_super_admin ?? false,
        },
        to.fullPath,
    );
});

router.afterEach((to) => {
    document.title = to.meta.title
        ? `${to.meta.title} - Budgeting`
        : 'Budgeting';
});
