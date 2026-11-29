<script setup lang="ts">
import { Monitor, Moon, Sun } from '@lucide/vue';
import { useRouter } from 'vue-router';
import { toast } from 'vue-sonner';
import { useApiForm } from '@/core/api';
import type { Appearance } from '@/core/api';
import PageHeading from '@/core/components/common/PageHeading.vue';
import InputError from '@/core/components/form/InputError.vue';
import { Button } from '@/core/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/core/components/ui/card';
import { Input } from '@/core/components/ui/input';
import { Label } from '@/core/components/ui/label';
import { Spinner } from '@/core/components/ui/spinner';
import { useTheme } from '@/core/composables/useTheme';
import { useSession } from '@/core/stores/session';
import { updateProfile } from '../api';
import DeleteAccount from '../components/DeleteAccount.vue';
import SettingsNav from '../components/SettingsNav.vue';

const session = useSession();
const router = useRouter();
const theme = useTheme();

const form = useApiForm({
    name: session.user?.name ?? '',
    email: session.user?.email ?? '',
});

async function save(): Promise<void> {
    const emailChanged = form.values.email !== session.user?.email;
    const me = await form.submit((values) =>
        updateProfile({ name: values.name, email: values.email }),
    );

    if (!me) {
        return;
    }

    if (emailChanged && !me.email_verified) {
        toast.success('Profil disimpan. Cek email baru untuk verifikasi.');
        await router.push({ name: 'verify-email' });

        return;
    }

    toast.success('Profil disimpan.');
}

const appearances: { value: Appearance; label: string; icon: typeof Sun }[] = [
    { value: 'light', label: 'Terang', icon: Sun },
    { value: 'dark', label: 'Gelap', icon: Moon },
    { value: 'system', label: 'Ikuti perangkat', icon: Monitor },
];

async function setAppearance(value: Appearance): Promise<void> {
    const previous = theme.appearance.value;
    theme.adopt(value);
    try {
        await updateProfile({ appearance: value });
    } catch {
        theme.adopt(previous);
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
                <CardTitle>Profil</CardTitle>
                <CardDescription>
                    Nama tampil di transaksi yang kamu catat. Email dipakai
                    untuk masuk.
                </CardDescription>
            </CardHeader>
            <CardContent>
                <form class="grid gap-4" @submit.prevent="save">
                    <div class="grid gap-2">
                        <Label for="name">Nama</Label>
                        <Input
                            id="name"
                            v-model="form.values.name"
                            autocomplete="name"
                            required
                        />
                        <InputError :message="form.errors.value.name" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="email">Email</Label>
                        <Input
                            id="email"
                            v-model="form.values.email"
                            type="email"
                            autocomplete="username"
                            required
                        />
                        <InputError :message="form.errors.value.email" />
                        <p
                            v-if="session.user && !session.user.email_verified"
                            class="text-sm text-muted-foreground"
                        >
                            Email belum diverifikasi.
                            <RouterLink
                                :to="{ name: 'verify-email' }"
                                class="text-primary underline underline-offset-4"
                                >Kirim ulang link verifikasi</RouterLink
                            >
                        </p>
                        <p v-else class="text-xs text-muted-foreground">
                            Ganti email → kami kirim link verifikasi ke email
                            baru.
                        </p>
                    </div>
                    <InputError :message="form.errors.value.general" />
                    <div>
                        <Button type="submit" :disabled="form.processing.value">
                            <Spinner v-if="form.processing.value" />
                            Simpan
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>

        <Card>
            <CardHeader>
                <CardTitle>Tampilan</CardTitle>
                <CardDescription>
                    Tersimpan di akunmu, jadi ikut di perangkat lain.
                </CardDescription>
            </CardHeader>
            <CardContent>
                <div
                    role="radiogroup"
                    aria-label="Tampilan"
                    class="grid grid-cols-3 gap-2"
                >
                    <button
                        v-for="option in appearances"
                        :key="option.value"
                        type="button"
                        role="radio"
                        :aria-checked="theme.appearance.value === option.value"
                        class="flex flex-col items-center gap-1 rounded-lg border p-3 text-sm transition-colors hover:bg-accent aria-checked:border-primary aria-checked:bg-primary-soft aria-checked:text-primary"
                        @click="setAppearance(option.value)"
                    >
                        <component :is="option.icon" class="size-5" />
                        {{ option.label }}
                    </button>
                </div>
            </CardContent>
        </Card>

        <DeleteAccount />
    </div>
</template>
