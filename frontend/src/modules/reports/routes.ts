import type { RouteRecordRaw } from 'vue-router';

export const reportRoutes: RouteRecordRaw[] = [
    {
        path: '/reports',
        name: 'reports.index',
        component: () => import('./pages/Index.vue'),
        meta: { title: 'Laporan' },
    },
];
