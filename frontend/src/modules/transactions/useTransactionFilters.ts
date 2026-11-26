import { computed, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import type { LocationQuery } from 'vue-router';
import { useDebounceFn } from '@vueuse/core';
import type { TransactionFilters } from './api';
import {
    advancedFilterCount,
    cleanFilters,
    isFiltered as hasFilters,
    normalizeFilters,
} from './filters';

/*
 * Filter state lives in the URL (docs/15 §5). Every change replaces the query
 * so back/forward work on real page navigations only; the API query follows
 * the same object.
 */
export function useTransactionFilters() {
    const route = useRoute();
    const router = useRouter();

    const filters = ref<TransactionFilters>(
        normalizeFilters(route.query as Record<string, unknown>),
    );
    const search = ref(filters.value.q ?? '');

    // A link or the back button changes the URL: follow it.
    watch(
        () => route.query,
        (query: LocationQuery) => {
            filters.value = normalizeFilters(query as Record<string, unknown>);

            if ((query.q ?? '') !== search.value) {
                search.value = filters.value.q ?? '';
            }
        },
    );

    function visit(next: TransactionFilters): void {
        filters.value = next;
        void router.replace({ query: cleanFilters(next) });
    }

    function apply(patch: Partial<TransactionFilters>): void {
        visit({ ...filters.value, ...patch });
    }

    function reset(): void {
        search.value = '';
        visit({});
    }

    const applySearch = useDebounceFn(
        () => apply({ q: search.value || undefined }),
        300,
    );

    return {
        filters,
        search,
        apply,
        applySearch,
        reset,
        isFiltered: computed(() => hasFilters(filters.value)),
        advancedCount: computed(() => advancedFilterCount(filters.value)),
    };
}
