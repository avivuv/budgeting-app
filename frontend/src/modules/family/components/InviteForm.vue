<script setup lang="ts">
import { Mail } from '@lucide/vue';
import { toast } from 'vue-sonner';
import { useApiForm } from '@/core/api';
import InputError from '@/core/components/form/InputError.vue';
import NativeSelect from '@/core/components/form/NativeSelect.vue';
import { Button } from '@/core/components/ui/button';
import { Input } from '@/core/components/ui/input';
import { Label } from '@/core/components/ui/label';
import { Spinner } from '@/core/components/ui/spinner';
import { useInvite } from '../api';
import type { Role } from '../api';

/* Invite an email with a role; the link is valid 7 days (BR-I02, BR-I03). */
defineProps<{
    roles: { value: Role; label: string }[];
}>();

const invite = useInvite();
const form = useApiForm<{ email: string; role: Role }>({
    email: '',
    role: 'member',
});

async function submit(): Promise<void> {
    const result = await form.submit((values) =>
        invite.mutateAsync({ ...values }),
    );

    if (result) {
        toast.success(result.message);
        form.reset('email');
    }
}
</script>

<template>
    <form class="grid gap-4" @submit.prevent="submit">
        <div class="grid gap-2">
            <Label for="invite-email">Email</Label>
            <Input
                id="invite-email"
                v-model="form.values.email"
                type="email"
                placeholder="pasangan@email.com"
                required
            />
            <InputError :message="form.errors.value.email" />
        </div>
        <div class="grid gap-2">
            <Label for="invite-role">Peran</Label>
            <NativeSelect id="invite-role" v-model="form.values.role">
                <option
                    v-for="role in roles"
                    :key="role.value"
                    :value="role.value"
                >
                    {{ role.label }}
                </option>
            </NativeSelect>
            <InputError
                :message="form.errors.value.role ?? form.errors.value.general"
            />
        </div>
        <Button type="submit" :disabled="form.processing.value">
            <Spinner v-if="form.processing.value" />
            <Mail v-else class="size-4" />
            Kirim undangan
        </Button>
    </form>
</template>
