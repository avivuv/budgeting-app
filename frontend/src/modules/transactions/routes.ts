import type { RouteRecordRaw } from 'vue-router';

export const transactionRoutes: RouteRecordRaw[] = [
    {
        path: '/transactions',
        name: 'transactions.index',
        component: () => import('./pages/Index.vue'),
        meta: { title: 'Transaksi' },
    },
    {
        path: '/transactions/create',
        name: 'transactions.create',
        component: () => import('./pages/Form.vue'),
        meta: { title: 'Tambah transaksi' },
    },
    {
        path: '/transactions/:id/edit',
        name: 'transactions.edit',
        component: () => import('./pages/Form.vue'),
        props: true,
        meta: { title: 'Ubah transaksi' },
    },
];
