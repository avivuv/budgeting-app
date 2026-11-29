import type { RouteRecordRaw } from 'vue-router';

export const notificationRoutes: RouteRecordRaw[] = [
    {
        path: '/notifications',
        name: 'notifications.index',
        component: () => import('./pages/Index.vue'),
        meta: { title: 'Notifikasi' },
    },
];
