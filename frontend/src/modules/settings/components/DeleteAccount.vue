<script setup lang="ts">
import { useQueryClient } from '@tanstack/vue-query';
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { toast } from 'vue-sonner';
import { useApiForm } from '@/core/api';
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
import { Label } from '@/core/components/ui/label';
import { Spinner } from '@/core/components/ui/spinner';
import { deleteAccount } from '../api';

/** Delete the account (BR-I01: not while owning a family with members). */
const router = useRouter();
const queryClient = useQueryClient();
const open = ref(false);
const form = useApiForm({ password: '' });

async function confirm(): Promise<void> {
    const done = await form.submit(async (values) => {
        await deleteAccount(values.password);

        return true;
    });

    if (done) {
        open.value = false;
        queryClient.clear();
        toast.success('Akun dihapus.');
        await router.push({ name: 'login' });
    }
}

function show(): void {
    form.reset();
    form.clearErrors();
    open.value = true;
}
</script>

<template>
    <Card class="border-destructive/40">
        <CardHeader>
            <CardTitle>Hapus akun</CardTitle>
            <CardDescription>
                Akunmu dan semua token dihapus. Transaksi yang sudah kamu catat
                tetap ada di keluarga atas nama "Mantan anggota".
            </CardDescription>
        </CardHeader>
        <CardContent>
            <Button
                variant="destructive"
                data-test="delete-account"
                @click="show"
            >
                Hapus akun
            </Button>
        </CardContent>
    </Card>

    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-sm">
            <form class="grid gap-4" @submit.prevent="confirm">
                <DialogHeader>
                    <DialogTitle>Hapus akun?</DialogTitle>
                    <DialogDescription>
                        Tidak bisa dibatalkan. Masukkan password untuk
                        memastikan ini kamu.
                    </DialogDescription>
                </DialogHeader>
                <div class="grid gap-2">
                    <Label for="delete-password">Password</Label>
                    <PasswordInput
                        id="delete-password"
                        v-model="form.values.password"
                        autocomplete="current-password"
                        required
                    />
                    <InputError :message="form.errors.value.password" />
                    <InputError :message="form.errors.value.general" />
                </div>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="open = false"
                    >
                        Batal
                    </Button>
                    <Button
                        type="submit"
                        variant="destructive"
                        :disabled="form.processing.value"
                    >
                        <Spinner v-if="form.processing.value" />
                        Hapus akun saya
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
