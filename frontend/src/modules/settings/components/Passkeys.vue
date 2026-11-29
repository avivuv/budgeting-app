<script setup lang="ts">
import { Passkeys as PasskeyClient } from '@laravel/passkeys';
import { KeyRound, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import { ApiError, useApiForm } from '@/core/api';
import InputError from '@/core/components/form/InputError.vue';
import PasswordInput from '@/core/components/form/PasswordInput.vue';
import { Button } from '@/core/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/core/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/core/components/ui/dialog';
import { Input } from '@/core/components/ui/input';
import { Label } from '@/core/components/ui/label';
import { Skeleton } from '@/core/components/ui/skeleton';
import { Spinner } from '@/core/components/ui/spinner';
import { useDeletePasskey, usePasskeys, useRegisterPasskey } from '../api';
import type { Passkey } from '../api';
import { defaultPasskeyName } from '../passkey-name';

/*
 * Passkeys: sign in with the fingerprint or screen lock instead of a
 * password. Adding one runs the browser's WebAuthn dialog; removing one
 * asks the password (docs/api-contracts/settings.md).
 */
const passkeys = usePasskeys();
const register = useRegisterPasskey();
const remove = useDeletePasskey();
const supported = PasskeyClient.isSupported();

const adding = ref(false);
const removing = ref<Passkey | null>(null);
const addForm = useApiForm({ name: '', password: '' });
const removeForm = useApiForm({ password: '' });

const date = (iso: string | null) =>
    iso
        ? new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium' }).format(
              new Date(iso),
          )
        : '';

function startAdding(): void {
    addForm.reset();
    addForm.clearErrors();
    addForm.values.name = defaultPasskeyName(navigator.userAgent);
    adding.value = true;
}

async function add(): Promise<void> {
    const done = await addForm.submit(async (values) => {
        try {
            await register.mutateAsync({
                name: values.name,
                password: values.password,
            });
        } catch (error) {
            if (error instanceof ApiError) {
                throw error;
            }
            // The browser's own refusals (cancelled, already registered, …),
            // shown on the form like any other refusal.
            throw new ApiError(0, {
                message: passkeyMessage(
                    error instanceof Error ? error : new Error(),
                ),
            });
        }

        return true;
    });

    if (done) {
        adding.value = false;
        toast.success('Passkey ditambahkan.');
    }
}

function passkeyMessage(error: Error): string {
    switch (error.name) {
        case 'UserCancelledError':
            return 'Dibatalkan. Coba lagi bila ingin menambahkan passkey.';
        case 'PasskeyExistsError':
            return 'Perangkat ini sudah punya passkey untuk akunmu.';
        default:
            return 'Passkey belum bisa ditambahkan. Coba lagi.';
    }
}

function startRemoving(passkey: Passkey): void {
    removeForm.reset();
    removeForm.clearErrors();
    removing.value = passkey;
}

async function confirmRemove(): Promise<void> {
    const passkey = removing.value;
    if (!passkey) {
        return;
    }
    const done = await removeForm.submit(async (values) => {
        await remove.mutateAsync({ id: passkey.id, password: values.password });

        return true;
    });

    if (done) {
        removing.value = null;
        toast.success(`Passkey "${passkey.name}" dihapus.`);
    }
}
</script>

<template>
    <Card>
        <CardHeader>
            <CardTitle>Passkey</CardTitle>
            <CardDescription>
                Masuk dengan sidik jari, wajah, atau kunci layar perangkat —
                tanpa mengetik password.
            </CardDescription>
        </CardHeader>
        <CardContent class="grid gap-4">
            <Skeleton v-if="passkeys.isPending.value" class="h-16 rounded-lg" />
            <ul
                v-else-if="passkeys.data.value?.length"
                class="divide-y rounded-lg border"
            >
                <li
                    v-for="passkey in passkeys.data.value"
                    :key="passkey.id"
                    class="flex items-center gap-3 p-3"
                    data-test="passkey-row"
                >
                    <KeyRound class="size-5 shrink-0 text-muted-foreground" />
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium">{{ passkey.name }}</p>
                        <p class="text-xs text-muted-foreground">
                            <template v-if="passkey.authenticator"
                                >{{ passkey.authenticator }} ·
                            </template>
                            Dibuat {{ date(passkey.created_at) }}
                            <template v-if="passkey.last_used_at">
                                · terakhir dipakai
                                {{ date(passkey.last_used_at) }}</template
                            >
                        </p>
                    </div>
                    <Button
                        variant="ghost"
                        size="icon"
                        :aria-label="`Hapus passkey ${passkey.name}`"
                        @click="startRemoving(passkey)"
                    >
                        <Trash2 class="size-4" />
                    </Button>
                </li>
            </ul>
            <p v-else class="text-sm text-muted-foreground">
                Belum ada passkey.
            </p>

            <div>
                <Button v-if="supported" variant="outline" @click="startAdding">
                    Tambah passkey
                </Button>
                <p v-else class="text-sm text-muted-foreground">
                    Browser ini belum mendukung passkey.
                </p>
            </div>
        </CardContent>
    </Card>

    <Dialog v-model:open="adding">
        <DialogContent class="sm:max-w-sm">
            <form class="grid gap-4" @submit.prevent="add">
                <DialogHeader>
                    <DialogTitle>Tambah passkey</DialogTitle>
                    <DialogDescription>
                        Setelah ini browser meminta sidik jari atau kunci layar.
                    </DialogDescription>
                </DialogHeader>
                <div class="grid gap-2">
                    <Label for="passkey-name">Nama passkey</Label>
                    <Input
                        id="passkey-name"
                        v-model="addForm.values.name"
                        placeholder="mis. HP Ayah"
                        maxlength="255"
                        required
                    />
                    <InputError :message="addForm.errors.value.name" />
                </div>
                <div class="grid gap-2">
                    <Label for="passkey-password">Password</Label>
                    <PasswordInput
                        id="passkey-password"
                        v-model="addForm.values.password"
                        autocomplete="current-password"
                        required
                    />
                    <InputError :message="addForm.errors.value.general" />
                </div>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="adding = false"
                    >
                        Batal
                    </Button>
                    <Button type="submit" :disabled="addForm.processing.value">
                        <Spinner v-if="addForm.processing.value" />
                        Lanjutkan
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <Dialog
        :open="removing !== null"
        @update:open="(value) => !value && (removing = null)"
    >
        <DialogContent class="sm:max-w-sm">
            <form class="grid gap-4" @submit.prevent="confirmRemove">
                <DialogHeader>
                    <DialogTitle
                        >Hapus passkey "{{ removing?.name }}"?</DialogTitle
                    >
                    <DialogDescription>
                        Perangkat itu tidak bisa dipakai masuk tanpa password
                        lagi.
                    </DialogDescription>
                </DialogHeader>
                <div class="grid gap-2">
                    <Label for="remove-passkey-password">Password</Label>
                    <PasswordInput
                        id="remove-passkey-password"
                        v-model="removeForm.values.password"
                        autocomplete="current-password"
                        required
                    />
                    <InputError :message="removeForm.errors.value.password" />
                    <InputError :message="removeForm.errors.value.general" />
                </div>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="removing = null"
                    >
                        Batal
                    </Button>
                    <Button
                        type="submit"
                        variant="destructive"
                        :disabled="removeForm.processing.value"
                    >
                        <Spinner v-if="removeForm.processing.value" />
                        Hapus
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
