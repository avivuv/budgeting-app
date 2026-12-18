<script setup lang="ts">
import { Download, Trash2 } from '@lucide/vue';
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
import { useSession } from '@/core/stores/session';
import { useDeleteFamily } from '../api';

const session = useSession();
const router = useRouter();
const queryClient = useQueryClient();
const deleteFamily = useDeleteFamily();

const open = ref(false);
const form = useApiForm({ password: '' });

function showDeleteDialog(): void {
    form.reset();
    form.clearErrors();
    open.value = true;
}

async function confirmDelete(): Promise<void> {
    const familyId = session.currentFamilyId;
    if (familyId === null) {
        return;
    }

    const result = await form.submit((values) =>
        deleteFamily.mutateAsync({ familyId, password: values.password }),
    );

    if (result) {
        open.value = false;
        session.setUser(result.data);
        queryClient.clear();
        toast.success(result.message);
        await router.push({ name: 'home' });
    }
}
</script>

<template>
    <Card class="border-destructive/40">
        <CardHeader>
            <CardTitle class="text-base">Data &amp; keluarga</CardTitle>
            <CardDescription>
                Unduh seluruh data keluarga dalam arsip ZIP (JSON, CSV, dan
                struk) atau hapus keluarga ini (BR-I08).
            </CardDescription>
        </CardHeader>
        <CardContent class="flex flex-col gap-2">
            <Button variant="outline" class="justify-start gap-2" as-child>
                <a href="/api/v1/family/export" download>
                    <Download class="size-4" />
                    Unduh semua data (ZIP)
                </a>
            </Button>
            <Button
                variant="destructive"
                class="justify-start gap-2"
                data-test="delete-family"
                @click="showDeleteDialog"
            >
                <Trash2 class="size-4" />
                Hapus keluarga
            </Button>
        </CardContent>
    </Card>

    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-sm">
            <form class="grid gap-4" @submit.prevent="confirmDelete">
                <DialogHeader>
                    <DialogTitle>
                        Hapus {{ session.currentFamily?.name ?? 'keluarga' }}?
                    </DialogTitle>
                    <DialogDescription>
                        Seluruh data keluarga akan dihapus permanen setelah 30
                        hari. Masukkan password untuk melanjutkan.
                    </DialogDescription>
                </DialogHeader>
                <div class="grid gap-2">
                    <Label for="delete-family-password">Password</Label>
                    <PasswordInput
                        id="delete-family-password"
                        v-model="form.values.password"
                        autocomplete="current-password"
                        required
                    />
                    <InputError :message="form.errors.value.password" />
                    <InputError :message="form.errors.value.general" />
                </div>
                <DialogFooter class="gap-2">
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
                        <Spinner v-if="form.processing.value" class="mr-2" />
                        Hapus keluarga
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
