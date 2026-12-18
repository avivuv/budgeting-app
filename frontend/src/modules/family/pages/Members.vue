<script setup lang="ts">
import { LogOut, Trash2, UserMinus } from '@lucide/vue';
import { useQueryClient } from '@tanstack/vue-query';
import { computed, ref } from 'vue';
import { useRouter } from 'vue-router';
import { toast } from 'vue-sonner';
import { toastError } from '@/core/api';
import ConfirmDialog from '@/core/components/common/ConfirmDialog.vue';
import PageHeading from '@/core/components/common/PageHeading.vue';
import NativeSelect from '@/core/components/form/NativeSelect.vue';
import { Badge } from '@/core/components/ui/badge';
import { Button } from '@/core/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/core/components/ui/card';
import { Skeleton } from '@/core/components/ui/skeleton';
import { useSession } from '@/core/stores/session';
import {
    useChangeRole,
    useFamilySettings,
    useInvitations,
    useLeaveFamily,
    useMemberList,
    useRemoveMember,
    useRevokeInvitation,
    useUpdateFamilySettings,
} from '../api';
import type { FamilySummarySettings, Member, Role } from '../api';
import FamilyDataCard from '../components/FamilyDataCard.vue';
import InviteForm from '../components/InviteForm.vue';

const session = useSession();
const router = useRouter();
const queryClient = useQueryClient();

const members = useMemberList();
const canManage = computed(() => members.data.value?.meta.can_manage ?? false);
const roles = computed(() => members.data.value?.meta.roles ?? []);
const invitations = useInvitations(canManage);

const changeRole = useChangeRole();
const removeMember = useRemoveMember();
const revoke = useRevokeInvitation();
const leaveFamily = useLeaveFamily();

const removing = ref<Member | null>(null);
const removeOpen = ref(false);
const leaveOpen = ref(false);

/** The owner is fixed; nobody changes their own role (BR-I01, BR-I03). */
const manageable = (member: Member) =>
    canManage.value && member.role !== 'owner' && !member.is_self;

const date = (iso: string | null) =>
    iso
        ? new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium' }).format(
              new Date(iso),
          )
        : '';

async function setRole(member: Member, role: Role): Promise<void> {
    try {
        await changeRole.mutateAsync({ id: member.id, role });
        toast.success(`Peran ${member.name} diperbarui.`);
    } catch (error) {
        toastError(error);
        // Show the stored role again.
        await members.refetch();
    }
}

async function remove(): Promise<void> {
    const member = removing.value;
    if (!member) {
        return;
    }
    try {
        await removeMember.mutateAsync(member.id);
        toast.success(`${member.name} dikeluarkan.`);
    } catch (error) {
        toastError(error);
    } finally {
        removeOpen.value = false;
    }
}

async function leave(): Promise<void> {
    const familyId = session.currentFamilyId;
    if (familyId === null) {
        return;
    }
    try {
        const result = await leaveFamily.mutateAsync(familyId);
        session.setUser(result.data);
        queryClient.clear();
        toast.success(result.message);
        await router.push({ name: 'home' });
    } catch (error) {
        toastError(error);
    } finally {
        leaveOpen.value = false;
    }
}

async function revokeInvitation(id: number): Promise<void> {
    try {
        await revoke.mutateAsync(id);
        toast.success('Undangan dibatalkan.');
    } catch (error) {
        toastError(error);
    }
}

const familySettings = useFamilySettings();
const updateSettings = useUpdateFamilySettings();
const canManageSettings = computed(
    () => familySettings.data.value?.meta.can_manage ?? false,
);
const isOwner = computed(() => session.currentFamily?.role === 'owner');

async function toggleSummarySetting(
    key: keyof FamilySummarySettings,
    value: boolean,
): Promise<void> {
    try {
        const res = await updateSettings.mutateAsync({ [key]: value });
        toast.success(res.message);
    } catch (error) {
        toastError(error);
    }
}
</script>

<template>
    <PageHeading
        title="Anggota keluarga"
        description="Semua anggota mencatat ke buku yang sama. Peran menentukan apa yang boleh dilakukan."
    />

    <Skeleton v-if="members.isPending.value" class="h-48 rounded-xl" />

    <div v-else class="grid gap-6 lg:grid-cols-[1fr_22rem]">
        <Card>
            <CardHeader>
                <CardTitle
                    >{{ members.data.value?.data.length }} anggota</CardTitle
                >
            </CardHeader>
            <CardContent class="divide-y">
                <div
                    v-for="member in members.data.value?.data"
                    :key="member.id"
                    class="flex flex-wrap items-center gap-3 py-3"
                    data-test="member-row"
                >
                    <div
                        class="flex size-9 items-center justify-center rounded-full bg-primary-soft text-sm font-semibold text-primary"
                    >
                        {{ member.name.charAt(0).toUpperCase() }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium">
                            {{ member.name }}
                            <span
                                v-if="member.is_self"
                                class="text-xs text-muted-foreground"
                                >(kamu)</span
                            >
                        </p>
                        <p class="truncate text-xs text-muted-foreground">
                            {{ member.email }} · bergabung
                            {{ date(member.joined_at) }}
                        </p>
                    </div>
                    <NativeSelect
                        v-if="manageable(member)"
                        class="w-36"
                        :model-value="member.role"
                        :aria-label="`Peran ${member.name}`"
                        @update:model-value="setRole(member, $event as Role)"
                    >
                        <option
                            v-for="role in roles"
                            :key="role.value"
                            :value="role.value"
                        >
                            {{ role.label }}
                        </option>
                    </NativeSelect>
                    <Badge v-else variant="secondary">
                        {{ member.role_label }}
                    </Badge>
                    <Button
                        v-if="manageable(member)"
                        variant="ghost"
                        size="icon"
                        class="size-8 text-muted-foreground hover:text-destructive"
                        :aria-label="`Keluarkan ${member.name}`"
                        @click="
                            removing = member;
                            removeOpen = true;
                        "
                    >
                        <UserMinus class="size-4" />
                    </Button>
                    <Button
                        v-if="member.is_self && member.role !== 'owner'"
                        variant="outline"
                        size="sm"
                        @click="leaveOpen = true"
                    >
                        <LogOut class="size-4" /> Keluar
                    </Button>
                </div>
            </CardContent>
        </Card>

        <div v-if="canManage" class="flex flex-col gap-6">
            <Card>
                <CardHeader>
                    <CardTitle>Undang anggota</CardTitle>
                    <CardDescription>
                        Link undangan dikirim lewat email dan berlaku 7 hari.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <InviteForm :roles="roles" />
                </CardContent>
            </Card>

            <Card v-if="invitations.data.value?.length">
                <CardHeader>
                    <CardTitle>Menunggu konfirmasi</CardTitle>
                </CardHeader>
                <CardContent class="divide-y">
                    <div
                        v-for="invitation in invitations.data.value"
                        :key="invitation.id"
                        class="flex items-center gap-2 py-2"
                    >
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium">
                                {{ invitation.email }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{ invitation.role_label }} ·
                                <span
                                    :class="{
                                        'text-expense': invitation.is_expired,
                                    }"
                                >
                                    {{
                                        invitation.is_expired
                                            ? 'kedaluwarsa'
                                            : `s.d. ${date(invitation.expires_at)}`
                                    }}
                                </span>
                            </p>
                        </div>
                        <Button
                            variant="ghost"
                            size="icon"
                            class="size-8 text-muted-foreground hover:text-destructive"
                            :aria-label="`Batalkan undangan ${invitation.email}`"
                            @click="revokeInvitation(invitation.id)"
                        >
                            <Trash2 class="size-4" />
                        </Button>
                    </div>
                </CardContent>
            </Card>

            <Card v-if="familySettings.data.value">
                <CardHeader>
                    <CardTitle class="text-base">Ringkasan terjadwal</CardTitle>
                    <CardDescription>
                        Kirim ringkasan arus kas ke email & notifikasi anggota.
                    </CardDescription>
                </CardHeader>
                <CardContent class="flex flex-col gap-3 text-sm">
                    <label
                        class="flex cursor-pointer items-center justify-between gap-2"
                    >
                        <span>Ringkasan mingguan (Senin)</span>
                        <input
                            type="checkbox"
                            class="accent-primary size-4"
                            :checked="
                                familySettings.data.value.data
                                    .weekly_summary_enabled
                            "
                            :disabled="
                                !canManageSettings ||
                                updateSettings.isPending.value
                            "
                            @change="
                                toggleSummarySetting(
                                    'weekly_summary_enabled',
                                    ($event.target as HTMLInputElement).checked,
                                )
                            "
                        />
                    </label>
                    <label
                        class="flex cursor-pointer items-center justify-between gap-2"
                    >
                        <span>Ringkasan bulanan (awal periode)</span>
                        <input
                            type="checkbox"
                            class="accent-primary size-4"
                            :checked="
                                familySettings.data.value.data
                                    .monthly_summary_enabled
                            "
                            :disabled="
                                !canManageSettings ||
                                updateSettings.isPending.value
                            "
                            @change="
                                toggleSummarySetting(
                                    'monthly_summary_enabled',
                                    ($event.target as HTMLInputElement).checked,
                                )
                            "
                        />
                    </label>
                </CardContent>
            </Card>

            <FamilyDataCard v-if="isOwner" />

            <div class="rounded-lg border p-4 text-xs text-muted-foreground">
                <p class="mb-1 font-semibold text-foreground">Peran</p>
                <p><b>Admin</b>: kelola dompet, kategori, anggota.</p>
                <p><b>Anggota</b>: catat transaksi, ubah transaksi sendiri.</p>
                <p><b>Hanya lihat</b>: melihat saldo dan laporan.</p>
            </div>
        </div>
    </div>

    <ConfirmDialog
        v-model:open="removeOpen"
        :title="`Keluarkan ${removing?.name ?? ''}?`"
        description="Aksesnya ke keluarga ini langsung hilang. Transaksinya tetap tersimpan atas namanya."
        confirm-label="Keluarkan"
        :processing="removeMember.isPending.value"
        @confirm="remove"
    />
    <ConfirmDialog
        v-model:open="leaveOpen"
        title="Keluar dari keluarga ini?"
        description="Kamu tidak bisa melihat datanya lagi kecuali diundang kembali. Transaksimu tetap tersimpan."
        confirm-label="Keluar"
        :processing="leaveFamily.isPending.value"
        @confirm="leave"
    />
</template>
