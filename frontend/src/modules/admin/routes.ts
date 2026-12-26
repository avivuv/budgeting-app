import type { RouteRecordRaw } from 'vue-router';

export const adminRoutes: RouteRecordRaw[] = [
    {
        path: '/admin/families',
        name: 'admin.families',
        component: () => import('./pages/Families.vue'),
        meta: { title: 'Super Admin', family: false, superAdmin: true },
    },
];
