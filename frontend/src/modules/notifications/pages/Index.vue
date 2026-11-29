<script setup lang="ts">
import { useQueryClient } from '@tanstack/vue-query';
import { Bell, CheckCheck } from '@lucide/vue';
import { computed } from 'vue';
import { useRouter } from 'vue-router';
import { toast } from 'vue-sonner';
import { toastError } from '@/core/api';
import PageHeading from '@/core/components/common/PageHeading.vue';
import { Button } from '@/core/components/ui/button';
import { Card, CardContent } from '@/core/components/ui/card';
import { Skeleton } from '@/core/components/ui/skeleton';
import { Spinner } from '@/core/components/ui/spinner';
import { useSession } from '@/core/stores/session';
import { useMarkRead, useNotifications } from '../api';
import type { AppNotification } from '../api';
import { notificationTarget } from '../target';

/*
 * Notifications of the signed-in user (docs/07 §4b), from every family.
 * Tapping one marks it read and opens what it is about — in the family it
 * came from (the active family is switched first when needed).
 */
const router = useRouter();
const session = useSession();
const queryClient = useQueryClient();
const notifications = useNotifications();
const markRead = useMarkRead();

const list = computed(() => notifications.data.value?.data ?? []);
const unread = computed(() => notifications.data.value?.meta.unread_count ?? 0);

const familyName = (id: number | null) =>
    session.families.find((family) => family.id === id)?.name ?? null;

/** Shown only when the user is in more than one family. */
const showFamily = computed(() => session.families.length > 1);

async function open(item: AppNotification): Promise<void> {
    try {
        if (!item.read) {
            await markRead.mutateAsync(item.id);
        }

        const target = notificationTarget(item);
        if (!target) {
            return;
        }

        const familyId = item.family_id;
        if (
            familyId !== null &&
            familyId !== session.currentFamilyId &&
            familyName(familyId) !== null
        ) {
            await session.switchFamily(familyId);
            // Answers of the previous family must not show up (as the switcher).
            void queryClient.resetQueries();
            toast.success(`Sekarang di ${familyName(familyId)}.`);
        }

        await router.push(target);
    } catch (error) {
        toastError(error);
    }
}

async function readAll(): Promise<void> {
    try {
        await markRead.mutateAsync(undefined);
        toast.success('Semua notifikasi ditandai dibaca.');
    } catch (error) {
        toastError(error);
    }
}
</script>

<template>
    <div class="mx-auto flex w-full max-w-2xl flex-col gap-4">
        <PageHeading
            title="Notifikasi"
            description="Peringatan budget dan kabar lain dari keluarga."
        >
            <template v-if="unread > 0" #actions>
                <Button
                    variant="outline"
                    :disabled="markRead.isPending.value"
                    @click="readAll"
                >
                    <Spinner v-if="markRead.isPending.value" />
                    <CheckCheck v-else class="size-4" />
                    Tandai semua dibaca
                </Button>
            </template>
        </PageHeading>

        <Skeleton
            v-if="notifications.isPending.value"
            class="h-40 rounded-2xl"
        />

        <div
            v-else-if="list.length === 0"
            class="flex flex-col items-center gap-2 rounded-2xl border border-dashed p-10 text-center text-muted-foreground"
        >
            <Bell class="size-6" />
            <p>Belum ada notifikasi.</p>
        </div>

        <Card v-else class="gap-0 rounded-2xl py-0">
            <CardContent class="divide-y px-0">
                <button
                    v-for="item in list"
                    :key="item.id"
                    type="button"
                    class="flex min-h-11 w-full items-start gap-3 px-4 py-3 text-left hover:bg-muted/50 md:px-6"
                    @click="open(item)"
                >
                    <span
                        class="mt-1.5 size-2 shrink-0 rounded-full"
                        :class="item.read ? 'bg-transparent' : 'bg-primary'"
                        :aria-label="item.read ? undefined : 'Belum dibaca'"
                    />
                    <span class="min-w-0 flex-1">
                        <span
                            class="block text-sm"
                            :class="item.read ? '' : 'font-semibold'"
                            >{{ item.title }}</span
                        >
                        <span class="block text-sm text-muted-foreground">{{
                            item.message
                        }}</span>
                        <span class="mt-1 block text-xs text-muted-foreground">
                            {{ item.created_at_human }}
                            <template
                                v-if="showFamily && familyName(item.family_id)"
                            >
                                · {{ familyName(item.family_id) }}
                            </template>
                        </span>
                    </span>
                </button>
            </CardContent>
        </Card>
    </div>
</template>
