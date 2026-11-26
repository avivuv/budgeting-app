<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { computed } from 'vue';

/** Transactions live in the SPA since M4: a plain link, not an Inertia visit. */
const createPath = '/app/transactions/create';

/*
 * Desktop/tablet "+ Transaksi" FAB (docs/14 §4). On phones the same action
 * sits in the middle of the bottom navigation.
 */
const page = usePage();

const visible = computed(() => page.props.family?.can.write ?? false);
</script>

<template>
    <a
        v-if="visible"
        :href="createPath"
        class="fixed right-6 bottom-6 z-40 hidden size-14 items-center justify-center rounded-full bg-primary text-primary-foreground shadow-lg transition-colors hover:bg-primary-hover focus-visible:ring-4 focus-visible:ring-ring focus-visible:outline-none md:flex"
        aria-label="Catat transaksi"
        title="Catat transaksi"
    >
        <Plus class="size-6" />
    </a>
</template>
