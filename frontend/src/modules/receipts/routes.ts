import type { RouteRecordRaw } from 'vue-router';

export const receiptRoutes: RouteRecordRaw[] = [
    {
        path: '/receipts',
        name: 'receipts.index',
        component: () => import('./pages/Index.vue'),
        meta: { title: 'Scan struk' },
    },
    {
        path: '/receipts/:id(\\d+)',
        name: 'receipts.show',
        component: () => import('./pages/Show.vue'),
        meta: { title: 'Tinjau struk' },
    },
];
