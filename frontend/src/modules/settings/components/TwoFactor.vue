<script setup lang="ts">
import { ShieldCheck } from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import { useApiForm } from '@/core/api';
import InputError from '@/core/components/form/InputError.vue';
import PasswordInput from '@/core/components/form/PasswordInput.vue';
import { Badge } from '@/core/components/ui/badge';
import { Button } from '@/core/components/ui/button';
import {
    Card,
    CardAction,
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
import { Spinner } from '@/core/components/ui/spinner';
import { useSession } from '@/core/stores/session';
import {
    confirmTwoFactor,
    disableTwoFactor,
    regenerateRecoveryCodes,
    startTwoFactor,
} from '../api';
import type { TwoFactorSetup } from '../api';

/*
 * Two-factor with an authenticator app. Every action asks the current
 * password first (the API's replacement for "confirm password"); turning it
 * on ends with the recovery codes, shown once.
 */
type Action = 'enable' | 'disable' | 'codes';
type Step = 'password' | 'scan' | 'codes';

const session = useSession();
const enabled = computed(() => session.user?.two_factor_enabled ?? false);

const open = ref(false);
const action = ref<Action>('enable');
const step = ref<Step>('password');
const setup = ref<TwoFactorSetup | null>(null);
const codes = ref<string[]>([]);

const passwordForm = useApiForm({ password: '' });
const codeForm = useApiForm({ code: '' });

const titles: Record<Action, string> = {
    enable: 'Aktifkan autentikasi dua faktor',
    disable: 'Matikan autentikasi dua faktor',
    codes: 'Buat ulang kode cadangan',
};

function begin(next: Action): void {
    action.value = next;
    step.value = 'password';
    setup.value = null;
    codes.value = [];
    passwordForm.reset();
    passwordForm.clearErrors();
    codeForm.reset();
    codeForm.clearErrors();
    open.value = true;
}

async function submitPassword(): Promise<void> {
    const password = passwordForm.values.password;

    if (action.value === 'enable') {
        const result = await passwordForm.submit(() =>
            startTwoFactor(password),
        );
        if (result) {
            setup.value = result;
            step.value = 'scan';
        }
    } else if (action.value === 'codes') {
        const result = await passwordForm.submit(() =>
            regenerateRecoveryCodes(password),
        );
        if (result) {
            codes.value = result;
            step.value = 'codes';
        }
    } else {
        const done = await passwordForm.submit(async () => {
            await disableTwoFactor(password);

            return true;
        });
        if (done) {
            open.value = false;
            toast.success('Autentikasi dua faktor dimatikan.');
        }
    }
}

async function submitCode(): Promise<void> {
    const done = await codeForm.submit(async (values) => {
        await confirmTwoFactor(values.code);

        return true;
    });

    if (done) {
        codes.value = setup.value?.recovery_codes ?? [];
        step.value = 'codes';
        toast.success('Autentikasi dua faktor aktif.');
    }
}

async function copyCodes(): Promise<void> {
    try {
        await navigator.clipboard.writeText(codes.value.join('\n'));
        toast.success('Kode cadangan disalin.');
    } catch {
        toast.error('Tidak bisa menyalin. Catat kodenya secara manual.');
    }
}
</script>

<template>
    <Card>
        <CardHeader>
            <CardTitle>Autentikasi dua faktor</CardTitle>
            <CardDescription>
                Saat masuk, selain password kamu memasukkan kode dari aplikasi
                authenticator (Google Authenticator, Authy, …).
            </CardDescription>
            <CardAction>
                <Badge v-if="enabled" data-test="two-factor-status">
                    <ShieldCheck class="size-3.5" /> Aktif
                </Badge>
                <Badge v-else variant="secondary" data-test="two-factor-status">
                    Belum aktif
                </Badge>
            </CardAction>
        </CardHeader>
        <CardContent class="flex flex-wrap gap-2">
            <Button v-if="!enabled" @click="begin('enable')">Aktifkan</Button>
            <template v-else>
                <Button variant="outline" @click="begin('codes')">
                    Buat ulang kode cadangan
                </Button>
                <Button variant="destructive" @click="begin('disable')">
                    Matikan
                </Button>
            </template>
        </CardContent>
    </Card>

    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>{{ titles[action] }}</DialogTitle>
                <DialogDescription v-if="step === 'password'">
                    Masukkan password untuk memastikan ini kamu.
                </DialogDescription>
                <DialogDescription v-else-if="step === 'scan'">
                    Pindai QR ini dengan aplikasi authenticator, lalu ketik kode
                    6 digit yang muncul.
                </DialogDescription>
                <DialogDescription v-else>
                    Simpan kode cadangan ini di tempat aman. Masing-masing bisa
                    dipakai sekali untuk masuk bila HP hilang. Kode ini tidak
                    ditampilkan lagi.
                </DialogDescription>
            </DialogHeader>

            <form
                v-if="step === 'password'"
                class="grid gap-4"
                @submit.prevent="submitPassword"
            >
                <div class="grid gap-2">
                    <Label for="two-factor-password">Password</Label>
                    <PasswordInput
                        id="two-factor-password"
                        v-model="passwordForm.values.password"
                        autocomplete="current-password"
                        required
                    />
                    <InputError :message="passwordForm.errors.value.password" />
                    <InputError :message="passwordForm.errors.value.general" />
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
                        :variant="
                            action === 'disable' ? 'destructive' : 'default'
                        "
                        :disabled="passwordForm.processing.value"
                    >
                        <Spinner v-if="passwordForm.processing.value" />
                        Lanjutkan
                    </Button>
                </DialogFooter>
            </form>

            <form
                v-else-if="step === 'scan' && setup"
                class="grid gap-4"
                @submit.prevent="submitCode"
            >
                <!-- The SVG is drawn by our own server (Fortify), not user input. -->
                <div
                    class="mx-auto size-48 rounded-lg bg-white p-2 [&_svg]:size-full"
                    data-test="two-factor-qr"
                    v-html="setup.qr_code_svg"
                />
                <p class="text-center text-xs text-muted-foreground">
                    Tidak bisa memindai? Ketik kunci ini:
                    <code
                        class="block font-mono text-sm break-all text-foreground"
                        data-test="two-factor-key"
                        >{{ setup.setup_key }}</code
                    >
                </p>
                <div class="grid gap-2">
                    <Label for="two-factor-code">Kode 6 digit</Label>
                    <Input
                        id="two-factor-code"
                        v-model="codeForm.values.code"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        maxlength="6"
                        required
                    />
                    <InputError :message="codeForm.errors.value.code" />
                    <InputError :message="codeForm.errors.value.general" />
                </div>
                <DialogFooter>
                    <Button type="submit" :disabled="codeForm.processing.value">
                        <Spinner v-if="codeForm.processing.value" />
                        Aktifkan
                    </Button>
                </DialogFooter>
            </form>

            <div v-else class="grid gap-4">
                <ul
                    class="grid grid-cols-2 gap-2 rounded-lg bg-muted p-3 font-mono text-sm"
                    data-test="recovery-codes"
                >
                    <li v-for="code in codes" :key="code">{{ code }}</li>
                </ul>
                <DialogFooter>
                    <Button variant="outline" @click="copyCodes">Salin</Button>
                    <Button @click="open = false">Selesai</Button>
                </DialogFooter>
            </div>
        </DialogContent>
    </Dialog>
</template>
