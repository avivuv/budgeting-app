<script setup lang="ts">
import { RouterLink } from 'vue-router';

/** Tabs between the settings pages; scrolls sideways on a phone. */
const pages = [
    { name: 'settings.profile', title: 'Profil' },
    { name: 'settings.security', title: 'Keamanan' },
    { name: 'settings.api-tokens', title: 'Token API' },
    { name: 'settings.telegram', title: 'Telegram' },
] as const;
</script>

<template>
    <nav
        aria-label="Pengaturan"
        class="-mx-4 flex gap-1 overflow-x-auto border-b px-4 md:mx-0 md:px-0"
    >
        <RouterLink
            v-for="page in pages"
            :key="page.name"
            :to="{ name: page.name }"
            class="-mb-px shrink-0 border-b-2 border-transparent px-3 py-2 text-sm font-medium text-muted-foreground hover:text-foreground"
            exact-active-class="border-primary text-primary"
        >
            {{ page.title }}
        </RouterLink>
    </nav>
</template>
