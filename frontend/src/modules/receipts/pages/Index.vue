<script setup lang="ts">
import { Camera, FileUp, ReceiptText } from '@lucide/vue';
import { computed, ref, useTemplateRef } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { ApiError } from '@/core/api';
import PageHeading from '@/core/components/common/PageHeading.vue';
import InputError from '@/core/components/form/InputError.vue';
import { Button } from '@/core/components/ui/button';
import { Card, CardContent } from '@/core/components/ui/card';
import { Skeleton } from '@/core/components/ui/skeleton';
import { Spinner } from '@/core/components/ui/spinner';
import { useSession } from '@/core/stores/session';
import { useReceipts, useUploadReceipt } from '../api';
import ReceiptStatusBadge from '../components/ReceiptStatusBadge.vue';

/*
 * Upload a receipt, transfer proof, e-wallet screenshot or invoice (BR-H11).
 * The server reads it into a draft; nothing is saved as a transaction until
 * the user confirms on the next page (BR-H08).
 */
const session = useSession();
const router = useRouter();
const receipts = useReceipts();
const upload = useUploadReceipt();

const canScan = computed(() => session.can('write'));
const quota = computed(() => receipts.data.value?.meta.quota);
const maxFileMb = computed(() => receipts.data.value?.meta.max_file_mb ?? 10);
const error = ref<string | undefined>();
const dragging = ref(false);
const camera = useTemplateRef<HTMLInputElement>('camera');
const picker = useTemplateRef<HTMLInputElement>('picker');

async function send(file: File | undefined | null): Promise<void> {
    if (!file || upload.isPending.value) {
        return;
    }
    error.value = undefined;

    try {
        const result = await upload.mutateAsync(file);
        await router.push({
            name: 'receipts.show',
            params: { id: result.data.id },
        });
    } catch (e) {
        // Wrong format, duplicate (422) or quota used up (429), on the file.
        error.value =
            e instanceof ApiError
                ? (e.body.errors?.file?.[0] ?? e.message)
                : 'Terjadi kesalahan. Coba lagi.';
    } finally {
        if (camera.value) {
            camera.value.value = '';
        }
        if (picker.value) {
            picker.value.value = '';
        }
    }
}

function onChange(event: Event): void {
    void send((event.target as HTMLInputElement).files?.[0]);
}

function onDrop(event: DragEvent): void {
    dragging.value = false;
    void send(event.dataTransfer?.files?.[0]);
}
</script>

<template>
    <div class="mx-auto flex w-full max-w-3xl flex-col gap-4">
        <PageHeading
            title="Scan struk"
            description="Foto struk, bukti transfer, screenshot e-wallet, atau invoice PDF. Hasil baca ditinjau dulu sebelum disimpan."
        />

        <Card v-if="canScan" class="rounded-2xl">
            <CardContent class="flex flex-col gap-4">
                <div
                    data-test="dropzone"
                    class="flex flex-col items-center gap-3 rounded-xl border-2 border-dashed px-4 py-8 text-center transition-colors"
                    :class="
                        dragging
                            ? 'border-primary bg-primary-soft'
                            : 'border-border'
                    "
                    @dragover.prevent="dragging = true"
                    @dragleave.prevent="dragging = false"
                    @drop.prevent="onDrop"
                >
                    <span
                        class="flex size-12 items-center justify-center rounded-full bg-primary-soft text-primary"
                    >
                        <Spinner v-if="upload.isPending.value" class="size-5" />
                        <ReceiptText v-else class="size-5" />
                    </span>
                    <p class="text-sm text-muted-foreground">
                        <template v-if="upload.isPending.value">
                            Mengunggah…
                        </template>
                        <template v-else>
                            Tarik file ke sini, atau pilih di bawah. JPG, PNG,
                            WEBP, HEIC, atau PDF (maks. 3 halaman),
                            {{ maxFileMb }} MB.
                        </template>
                    </p>
                    <div class="flex flex-wrap justify-center gap-2">
                        <Button
                            type="button"
                            class="md:hidden"
                            :disabled="
                                upload.isPending.value || quota?.remaining === 0
                            "
                            @click="camera?.click()"
                        >
                            <Camera class="size-4" /> Ambil foto
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            :disabled="
                                upload.isPending.value || quota?.remaining === 0
                            "
                            @click="picker?.click()"
                        >
                            <FileUp class="size-4" /> Pilih file
                        </Button>
                    </div>
                    <input
                        ref="camera"
                        type="file"
                        accept="image/*"
                        capture="environment"
                        class="hidden"
                        aria-label="Ambil foto struk"
                        @change="onChange"
                    />
                    <input
                        ref="picker"
                        type="file"
                        accept="image/*,application/pdf"
                        class="hidden"
                        aria-label="Pilih file struk"
                        @change="onChange"
                    />
                </div>
                <InputError :message="error" />
                <p v-if="quota" class="text-xs text-muted-foreground">
                    Sisa kuota bulan ini:
                    <span class="font-medium text-foreground tabular-nums">
                        {{ quota.remaining }} dari {{ quota.limit }}
                    </span>
                    scan.
                </p>
            </CardContent>
        </Card>

        <h3 class="mt-2 text-sm font-semibold text-muted-foreground">
            Struk terakhir
        </h3>

        <Skeleton v-if="receipts.isPending.value" class="h-32 rounded-2xl" />

        <div
            v-else-if="(receipts.data.value?.data.length ?? 0) === 0"
            class="rounded-2xl border border-dashed p-10 text-center"
        >
            <p class="font-medium">Belum ada struk</p>
            <p class="mt-1 text-sm text-muted-foreground">
                Struk yang kamu unggah muncul di sini.
            </p>
        </div>

        <Card v-else class="gap-0 rounded-2xl py-0">
            <CardContent class="divide-y px-0">
                <RouterLink
                    v-for="receipt in receipts.data.value?.data"
                    :key="receipt.id"
                    :to="{ name: 'receipts.show', params: { id: receipt.id } }"
                    class="flex items-center gap-3 px-4 py-3 transition-colors hover:bg-accent md:px-6"
                >
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium">
                            {{ receipt.merchant ?? 'Struk #' + receipt.id }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{ receipt.document_type_label ?? 'Struk' }}
                            <template v-if="receipt.receipt_date">
                                · {{ receipt.receipt_date }}
                            </template>
                        </p>
                    </div>
                    <span
                        v-if="receipt.total_formatted"
                        class="text-sm font-semibold tabular-nums"
                    >
                        {{ receipt.total_formatted }}
                    </span>
                    <ReceiptStatusBadge
                        :status="receipt.status"
                        :label="receipt.status_label"
                    />
                </RouterLink>
            </CardContent>
        </Card>
    </div>
</template>
