<script setup lang="ts">
import { TriangleAlert } from '@lucide/vue';
import { useQueryClient } from '@tanstack/vue-query';
import { computed, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { toast } from 'vue-sonner';
import { ApiError } from '@/core/api';
import InputError from '@/core/components/form/InputError.vue';
import { Alert, AlertDescription } from '@/core/components/ui/alert';
import { Button } from '@/core/components/ui/button';
import { Skeleton } from '@/core/components/ui/skeleton';
import { Spinner } from '@/core/components/ui/spinner';
import { useSession } from '@/core/stores/session';
import { useAcceptInvitation, useInvitationPreview } from '../api';

/*
 * Opened from the invitation email (BR-I02). The invited person signs in
 * first (the route guard sends them back here), then joins the family.
 */
const route = useRoute();
const router = useRouter();
const session = useSession();
const queryClient = useQueryClient();

const token = computed(() => String(route.params.token));
const preview = useInvitationPreview(token);
const accept = useAcceptInvitation();
const error = ref<string | undefined>();

const notFound = computed(
    () =>
        preview.error.value instanceof ApiError &&
        preview.error.value.status === 404,
);

async function join(): Promise<void> {
    error.value = undefined;
    try {
        const result = await accept.mutateAsync(token.value);
        session.setUser(result.data);
        queryClient.clear();
        toast.success(result.message);
        await router.push({ name: 'home' });
    } catch (e) {
        error.value =
            e instanceof ApiError ? e.message : 'Terjadi kesalahan. Coba lagi.';
    }
}
</script>

<template>
    <Skeleton v-if="preview.isPending.value" class="h-32 rounded-xl" />

    <Alert v-else-if="notFound" variant="destructive">
        <TriangleAlert class="size-4" />
        <AlertDescription>
            Undangan tidak ditemukan. Mungkin sudah dibatalkan; minta undangan
            baru ke pengundang.
        </AlertDescription>
    </Alert>

    <div v-else-if="preview.data.value" class="flex flex-col gap-6 text-center">
        <p data-test="invitation-summary">
            Kamu diundang bergabung ke
            <b>{{ preview.data.value.family_name }}</b> sebagai
            <b>{{ preview.data.value.role_label }}</b
            >.
        </p>

        <Alert
            v-if="preview.data.value.problem"
            variant="destructive"
            class="text-left"
        >
            <TriangleAlert class="size-4" />
            <AlertDescription>{{
                preview.data.value.problem
            }}</AlertDescription>
        </Alert>

        <template v-else>
            <Button
                class="w-full"
                :disabled="accept.isPending.value"
                @click="join"
            >
                <Spinner v-if="accept.isPending.value" />
                Terima undangan
            </Button>
            <InputError :message="error" />
        </template>

        <p class="text-xs text-muted-foreground">
            Undangan untuk {{ preview.data.value.email }}.
        </p>
    </div>
</template>
