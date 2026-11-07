import type { RouteRecordRaw } from 'vue-router';

export const savingRoutes: RouteRecordRaw[] = [
    {
        path: '/savings',
        name: 'savings.index',
        component: () => import('./pages/Index.vue'),
        meta: { title: 'Tabungan' },
    },
];
