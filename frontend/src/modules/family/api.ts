import { useMutation, useQuery } from '@tanstack/vue-query';
import { computed, toValue } from 'vue';
import type { MaybeRefOrGetter } from 'vue';
import { api, useInvalidate } from '@/core/api';
import type { Envelope, Me, Schemas } from '@/core/api';
import { useSession } from '@/core/stores/session';

/* Family members and invitations (docs/api-contracts/family.md). */
export type Member = Schemas['MemberResource'];
export type Invitation = Schemas['InvitationResource'];
export type Role = 'admin' | 'member' | 'viewer';

export type MemberList = {
    data: Member[];
    meta: { can_manage: boolean; roles: { value: Role; label: string }[] };
};

export type InvitationPreview = {
    family_name: string | null;
    email: string;
    role: string;
    role_label: string;
    expires_at: string;
    can_accept: boolean;
    problem: string | null;
};

function useMemberQuery() {
    const session = useSession();

    return useQuery({
        queryKey: computed(() => ['members', session.currentFamilyId]),
        queryFn: () => api.get<MemberList>('/members'),
        enabled: computed(() => session.currentFamilyId !== null),
        staleTime: 5 * 60_000,
    });
}

/** Just the members (e.g. the "recorded by" filter). */
export function useMembers() {
    const query = useMemberQuery();

    return { ...query, data: computed(() => query.data.value?.data) };
}

/** Members with the managing rights and the roles that can be given. */
export const useMemberList = useMemberQuery;

export function useInvitations(enabled: MaybeRefOrGetter<boolean>) {
    const session = useSession();

    return useQuery({
        queryKey: computed(() => ['invitations', session.currentFamilyId]),
        queryFn: () =>
            api.get<{ data: Invitation[] }>('/invitations').then((r) => r.data),
        enabled: computed(
            () => toValue(enabled) && session.currentFamilyId !== null,
        ),
    });
}

export function useChangeRole() {
    const invalidate = useInvalidate();

    return useMutation({
        mutationFn: ({ id, role }: { id: number; role: Role }) =>
            api.patch<Envelope<Member>>(`/members/${id}`, { role }),
        onSuccess: () => invalidate(['members']),
    });
}

export function useRemoveMember() {
    const invalidate = useInvalidate();

    return useMutation({
        mutationFn: (id: number) => api.delete(`/members/${id}`),
        onSuccess: () => invalidate(['members']),
    });
}

export function useInvite() {
    const invalidate = useInvalidate();

    return useMutation({
        mutationFn: (input: { email: string; role: Role }) =>
            api.post<Envelope<Invitation> & { message: string }>(
                '/invitations',
                input,
            ),
        onSuccess: () => invalidate(['invitations']),
    });
}

export function useRevokeInvitation() {
    const invalidate = useInvalidate();

    return useMutation({
        mutationFn: (id: number) => api.delete(`/invitations/${id}`),
        onSuccess: () => invalidate(['invitations']),
    });
}

/** Leave a family; answers with the new Me (another family may be active). */
export function useLeaveFamily() {
    return useMutation({
        mutationFn: (familyId: number) =>
            api.post<Envelope<Me> & { message: string }>(
                `/families/${familyId}/leave`,
            ),
    });
}

export function useInvitationPreview(token: MaybeRefOrGetter<string>) {
    return useQuery({
        queryKey: computed(() => ['invitation-token', toValue(token)]),
        queryFn: () =>
            api
                .get<Envelope<InvitationPreview>>(
                    `/invitations/token/${encodeURIComponent(toValue(token))}`,
                )
                .then((r) => r.data),
        retry: false,
    });
}

export type FamilySummarySettings = {
    weekly_summary_enabled: boolean;
    monthly_summary_enabled: boolean;
};

export function useFamilySettings() {
    const session = useSession();

    return useQuery({
        queryKey: computed(() => ['family-settings', session.currentFamilyId]),
        queryFn: () =>
            api.get<{
                data: FamilySummarySettings;
                meta: { can_manage: boolean };
            }>('/family/settings'),
        enabled: computed(() => session.currentFamilyId !== null),
    });
}

export function useUpdateFamilySettings() {
    const invalidate = useInvalidate();

    return useMutation({
        mutationFn: (input: Partial<FamilySummarySettings>) =>
            api.patch<{ message: string; data: FamilySummarySettings }>(
                '/family/settings',
                input,
            ),
        onSuccess: () => invalidate(['family-settings']),
    });
}

export function useAcceptInvitation() {
    return useMutation({
        mutationFn: (token: string) =>
            api.post<Envelope<Me> & { message: string }>(
                `/invitations/token/${encodeURIComponent(token)}/accept`,
            ),
    });
}

export function useDeleteFamily() {
    return useMutation({
        mutationFn: ({
            familyId,
            password,
        }: {
            familyId: number;
            password: string;
        }) =>
            api.delete<Envelope<Me> & { message: string }>(
                `/families/${familyId}`,
                { password },
            ),
    });
}
