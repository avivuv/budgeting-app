import type { RouteRecordRaw } from 'vue-router';

export const categoryRoutes: RouteRecordRaw[] = [
    {
        path: '/categories',
        name: 'categories.index',
        component: () => import('./pages/Index.vue'),
        meta: { title: 'Kategori' },
    },
];
