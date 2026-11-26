import type { InertiaLinkProps } from '@inertiajs/vue3';
import type { LucideIcon } from '@lucide/vue';

export type BreadcrumbItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
};

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon;
    isActive?: boolean;
    /**
     * A plain browser navigation instead of an Inertia visit. Needed while
     * pages move to the SPA (docs/18 §4): an Inertia visit to a page the SPA
     * serves (e.g. /app/wallets) replaces the document with a white modal.
     */
    reload?: boolean;
};
