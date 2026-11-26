import type { RouteRecordRaw } from 'vue-router';

export const walletRoutes: RouteRecordRaw[] = [
    {
        path: '/wallets',
        name: 'wallets.index',
        component: () => import('./pages/Index.vue'),
        meta: { title: 'Dompet' },
    },
];
