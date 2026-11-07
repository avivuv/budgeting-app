import type { RouteRecordRaw } from 'vue-router';

export const familyRoutes: RouteRecordRaw[] = [
    {
        path: '/members',
        name: 'members.index',
        component: () => import('./pages/Members.vue'),
        meta: { title: 'Anggota' },
    },
    {
        // The invited person may have no family yet (BR-I07).
        path: '/invitations/:token',
        name: 'invitations.show',
        component: () => import('./pages/AcceptInvitation.vue'),
        meta: {
            layout: 'auth',
            family: false,
            title: 'Undangan keluarga',
            description: 'Bergabung untuk mencatat keuangan bersama.',
        },
    },
];
