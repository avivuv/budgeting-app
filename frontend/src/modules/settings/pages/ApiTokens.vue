<script setup lang="ts">
import { Check, Copy, KeyRound, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import { toastError, useApiForm } from '@/core/api';
import ConfirmDialog from '@/core/components/common/ConfirmDialog.vue';
import PageHeading from '@/core/components/common/PageHeading.vue';
import InputError from '@/core/components/form/InputError.vue';
import {
    Alert,
    AlertDescription,
    AlertTitle,
} from '@/core/components/ui/alert';
import { Badge } from '@/core/components/ui/badge';
import { Button } from '@/core/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/core/components/ui/card';
import { Checkbox } from '@/core/components/ui/checkbox';
import { Input } from '@/core/components/ui/input';
import { Label } from '@/core/components/ui/label';
import { Skeleton } from '@/core/components/ui/skeleton';
import { Spinner } from '@/core/components/ui/spinner';
import {
    createToken,
    useRevokeToken,
    useTokens,
    useTokensRefresh,
} from '../api';
import type { ApiToken } from '../api';
import SettingsNav from '../components/SettingsNav.vue';

/*
 * Personal tokens for other apps (phone shortcuts, scripts, spreadsheets)
 * that read the family's data through /api/v1. The secret is shown once.
 */
const tokens = useTokens();
const refresh = useTokensRefresh();
const revoke = useRevokeToken();

const form = useApiForm({ name: '', can_write: false });
const newToken = ref<string | null>(null);
const copied = ref(false);
const revoking = ref<ApiToken | null>(null);
const revokeOpen = ref(false);

const date = (iso: string | null) =>
    iso
        ? new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium' }).format(
              new Date(iso),
          )
        : null;

async function create(): Promise<void> {
    const result = await form.submit((values) => createToken(values));

    if (result) {
        newToken.value = result.data.plain_text_token;
        copied.value = false;
        form.reset();
        toast.success(result.message);
        await refresh();
    }
}

async function copy(): Promise<void> {
    if (!newToken.value) {
        return;
    }
    try {
        await navigator.clipboard.writeText(newToken.value);
        copied.value = true;
    } catch {
        toast.error('Tidak bisa menyalin. Salin tokennya secara manual.');
    }
}

function askRevoke(token: ApiToken): void {
    revoking.value = token;
    revokeOpen.value = true;
}

async function confirmRevoke(): Promise<void> {
    const token = revoking.value;
    if (!token) {
        return;
    }
    try {
        await revoke.mutateAsync(token.id);
        toast.success(`Token "${token.name}" dicabut.`);
    } catch (error) {
        toastError(error);
    } finally {
        revokeOpen.value = false;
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
        <Alert v-if="newToken" data-test="new-token">
            <KeyRound class="size-4" />
            <AlertTitle>Simpan token ini sekarang</AlertTitle>
            <AlertDescription class="grid gap-2">
                <p>Token hanya ditampilkan sekali.</p>
                <div class="flex items-center gap-2">
                    <code
                        class="flex-1 truncate rounded bg-muted px-2 py-1 font-mono text-xs"
                        data-test="new-token-value"
                        >{{ newToken }}</code
                    >
                    <Button size="sm" variant="outline" @click="copy">
                        <Check v-if="copied" class="size-4" />
                        <Copy v-else class="size-4" />
                        {{ copied ? 'Tersalin' : 'Salin' }}
                    </Button>
                </div>
            </AlertDescription>
        </Alert>

        <Card>
            <CardHeader>
                <CardTitle>Buat token</CardTitle>
                <CardDescription>
                    Untuk aplikasi lain yang mengakses data lewat REST API
                    /api/v1. Token berlaku 90 hari.
                </CardDescription>
            </CardHeader>
            <CardContent>
                <form class="grid gap-4" @submit.prevent="create">
                    <div class="grid gap-2">
                        <Label for="token-name">Nama token</Label>
                        <Input
                            id="token-name"
                            v-model="form.values.name"
                            placeholder="mis. Spreadsheet, Shortcut HP"
                            maxlength="255"
                            required
                        />
                        <InputError :message="form.errors.value.name" />
                    </div>
                    <Label class="flex items-start gap-3 font-normal">
                        <Checkbox
                            v-model="form.values.can_write"
                            class="mt-0.5"
                        />
                        <span>
                            Boleh mengubah data
                            <span class="block text-xs text-muted-foreground">
                                Tanpa centang, token hanya bisa membaca.
                            </span>
                        </span>
                    </Label>
                    <InputError :message="form.errors.value.general" />
                    <div>
                        <Button type="submit" :disabled="form.processing.value">
                            <Spinner v-if="form.processing.value" />
                            Buat token
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>

        <Card>
            <CardHeader>
                <CardTitle>Token aktif</CardTitle>
            </CardHeader>
            <CardContent>
                <Skeleton
                    v-if="tokens.isPending.value"
                    class="h-16 rounded-lg"
                />
                <ul
                    v-else-if="tokens.data.value?.length"
                    class="divide-y rounded-lg border"
                >
                    <li
                        v-for="token in tokens.data.value"
                        :key="token.id"
                        class="flex items-center gap-3 p-3"
                        data-test="token-row"
                    >
                        <div class="min-w-0 flex-1">
                            <p class="flex items-center gap-2 font-medium">
                                <span class="truncate">{{ token.name }}</span>
                                <Badge
                                    :variant="
                                        token.can_write
                                            ? 'default'
                                            : 'secondary'
                                    "
                                >
                                    {{
                                        token.can_write
                                            ? 'Baca & tulis'
                                            : 'Baca saja'
                                    }}
                                </Badge>
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{
                                    token.last_used_at
                                        ? `Terakhir dipakai ${date(token.last_used_at)}`
                                        : 'Belum pernah dipakai'
                                }}
                                <template v-if="token.expires_at">
                                    · berlaku sampai
                                    {{ date(token.expires_at) }}</template
                                >
                            </p>
                        </div>
                        <Button
                            variant="ghost"
                            size="icon"
                            :aria-label="`Cabut token ${token.name}`"
                            @click="askRevoke(token)"
                        >
                            <Trash2 class="size-4" />
                        </Button>
                    </li>
                </ul>
                <p v-else class="text-sm text-muted-foreground">
                    Belum ada token.
                </p>
            </CardContent>
        </Card>
    </div>

    <ConfirmDialog
        v-model:open="revokeOpen"
        :title="`Cabut token “${revoking?.name ?? ''}”?`"
        description="Aplikasi yang memakainya langsung berhenti bekerja."
        confirm-label="Cabut"
        :processing="revoke.isPending.value"
        @confirm="confirmRevoke"
    />
</template>
