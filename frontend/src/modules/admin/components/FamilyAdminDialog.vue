<script setup lang="ts">
import { toast } from 'vue-sonner';
import { useApiForm } from '@/core/api';
import InputError from '@/core/components/form/InputError.vue';
import { Button } from '@/core/components/ui/button';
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
import { useUpdateAdminFamily, type AdminFamily } from '../api';

const props = defineProps<{ family: AdminFamily }>();
const open = defineModel<boolean>('open', { required: true });
const update = useUpdateAdminFamily();
const form = useApiForm({
    receipt_quota_monthly: props.family.receipt_quota_monthly,
    suspended: props.family.suspended_at !== null,
});

async function submit() {
    const result = await form.submit((values) =>
        update.mutateAsync({ id: props.family.id, ...values }),
    );
    if (result) {
        toast.success('Pengaturan keluarga disimpan.');
        open.value = false;
    }
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md">
            <form class="grid gap-4" @submit.prevent="submit">
                <DialogHeader>
                    <DialogTitle>Kelola {{ family.name }}</DialogTitle>
                    <DialogDescription
                        >Atur kuota scan bulanan dan akses keluarga
                        ini.</DialogDescription
                    >
                </DialogHeader>
                <div class="grid gap-2">
                    <Label for="admin-quota">Kuota scan bulanan</Label>
                    <Input
                        id="admin-quota"
                        v-model.number="form.values.receipt_quota_monthly"
                        type="number"
                        min="0"
                        max="1000000"
                        step="1"
                        required
                    />
                    <p class="text-sm text-muted-foreground">
                        Isi 0 untuk menonaktifkan scan baru. Pemakaian yang
                        sudah tercatat tetap tersimpan.
                    </p>
                    <InputError
                        :message="form.errors.value.receipt_quota_monthly"
                    />
                </div>
                <label class="flex items-center gap-3 rounded-xl border p-3">
                    <input
                        v-model="form.values.suspended"
                        type="checkbox"
                        class="size-4 accent-primary"
                    />
                    <span>Tangguhkan keluarga</span>
                </label>
                <p class="text-sm text-muted-foreground">
                    Saat ditangguhkan, anggota tidak dapat membaca atau mengubah
                    data keluarga. Hapus centang untuk mengaktifkan kembali.
                </p>
                <InputError
                    :message="
                        form.errors.value.suspended || form.errors.value.general
                    "
                />
                <DialogFooter class="gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        @click="open = false"
                        >Batal</Button
                    >
                    <Button type="submit" :disabled="form.processing.value"
                        >Simpan pengaturan</Button
                    >
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
