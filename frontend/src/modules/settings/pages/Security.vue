<script setup lang="ts">
import { toast } from 'vue-sonner';
import { useApiForm } from '@/core/api';
import PageHeading from '@/core/components/common/PageHeading.vue';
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
import { Label } from '@/core/components/ui/label';
import { Spinner } from '@/core/components/ui/spinner';
import { changePassword } from '../api';
import Passkeys from '../components/Passkeys.vue';
import SettingsNav from '../components/SettingsNav.vue';
import TwoFactor from '../components/TwoFactor.vue';

const form = useApiForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

async function save(): Promise<void> {
    const result = await form.submit((values) => changePassword(values));

    if (result) {
        form.reset();
        toast.success(result.message);
    } else {
        form.reset('password', 'password_confirmation');
    }
}
</script>

<template>
    <PageHeading
        title="Pengaturan"
        description="Akunmu sendiri: berlaku di semua keluarga yang kamu ikuti."
    />

    <SettingsNav />

    <div class="grid max-w-2xl gap-6">
        <Card>
            <CardHeader>
                <CardTitle>Ganti password</CardTitle>
                <CardDescription>
                    Minimal 8 karakter. Pakai password yang tidak dipakai di
                    tempat lain.
                </CardDescription>
            </CardHeader>
            <CardContent>
                <form class="grid gap-4" @submit.prevent="save">
                    <div class="grid gap-2">
                        <Label for="current_password">Password sekarang</Label>
                        <PasswordInput
                            id="current_password"
                            v-model="form.values.current_password"
                            autocomplete="current-password"
                            required
                        />
                        <InputError
                            :message="form.errors.value.current_password"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="password">Password baru</Label>
                        <PasswordInput
                            id="password"
                            v-model="form.values.password"
                            autocomplete="new-password"
                            required
                        />
                        <InputError :message="form.errors.value.password" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="password_confirmation"
                            >Ulangi password baru</Label
                        >
                        <PasswordInput
                            id="password_confirmation"
                            v-model="form.values.password_confirmation"
                            autocomplete="new-password"
                            required
                        />
                        <InputError
                            :message="form.errors.value.password_confirmation"
                        />
                    </div>
                    <InputError :message="form.errors.value.general" />
                    <div>
                        <Button type="submit" :disabled="form.processing.value">
                            <Spinner v-if="form.processing.value" />
                            Simpan password
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>

        <TwoFactor />

        <Passkeys />
    </div>
</template>
