import type { RouteRecordRaw } from 'vue-router';

export const budgetRoutes: RouteRecordRaw[] = [
    {
        path: '/budgets',
        name: 'budgets.index',
        component: () => import('./pages/Index.vue'),
        meta: { title: 'Budget' },
    },
];
