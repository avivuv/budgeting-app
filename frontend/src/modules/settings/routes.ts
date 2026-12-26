import type { RouteRecordRaw } from 'vue-router';

/*
 * The signed-in user's own account. It does not need an active family, and
 * the profile is reachable before the email is verified (to fix a typo).
 */
export const settingsRoutes: RouteRecordRaw[] = [
    {
        path: '/settings/telegram',
        name: 'settings.telegram',
        component: () => import('./pages/Telegram.vue'),
        meta: { title: 'Telegram', family: false },
    },
    { path: '/settings', redirect: { name: 'settings.profile' } },
    {
        path: '/settings/profile',
        name: 'settings.profile',
        component: () => import('./pages/Profile.vue'),
        meta: { title: 'Profil', family: false, verified: false },
    },
    {
        path: '/settings/security',
        name: 'settings.security',
        component: () => import('./pages/Security.vue'),
        meta: { title: 'Keamanan', family: false },
    },
    {
        path: '/settings/api-tokens',
        name: 'settings.api-tokens',
        component: () => import('./pages/ApiTokens.vue'),
        meta: { title: 'Token API', family: false },
    },
];
