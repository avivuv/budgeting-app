import type { RouteRecordRaw } from 'vue-router';

export const recurringRoutes: RouteRecordRaw[] = [
    {
        path: '/recurring',
        name: 'recurring.index',
        component: () => import('./pages/Index.vue'),
        meta: { title: 'Transaksi berulang' },
    },
];
