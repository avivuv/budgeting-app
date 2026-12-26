import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query';
import { computed, type Ref } from 'vue';
import { api } from '@/core/api';
import type { components, operations } from '@/core/api/schema';

export type AdminFamily = components['schemas']['AdminFamilyResource'];
type FamilyList =
    operations['v1.admin.families.index']['responses'][200]['content']['application/json'];

export function useAdminFamilies(
    filters: Ref<{ search: string; status: string; page: number }>,
) {
    return useQuery({
        queryKey: computed(() => ['admin-families', filters.value]),
        queryFn: () =>
            api.get<FamilyList>('/admin/families', {
                query: {
                    ...filters.value,
                    status: filters.value.status || undefined,
                },
            }),
    });
}

export function useUpdateAdminFamily() {
    const client = useQueryClient();
    return useMutation({
        mutationFn: ({
            id,
            ...input
        }: {
            id: number;
            receipt_quota_monthly?: number;
            suspended?: boolean;
        }) => api.patch<{ data: AdminFamily }>(`/admin/families/${id}`, input),
        onSuccess: () =>
            client.invalidateQueries({ queryKey: ['admin-families'] }),
    });
}
