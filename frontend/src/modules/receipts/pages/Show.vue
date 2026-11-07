<script setup lang="ts">
import { CircleAlert, FileText, ScanLine } from '@lucide/vue';
import { computed, ref } from 'vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';
import { toast } from 'vue-sonner';
import { toastError } from '@/core/api';
import ConfirmDialog from '@/core/components/common/ConfirmDialog.vue';
import { Button } from '@/core/components/ui/button';
import { Card, CardContent } from '@/core/components/ui/card';
import { Skeleton } from '@/core/components/ui/skeleton';
import { Spinner } from '@/core/components/ui/spinner';
import { useSession } from '@/core/stores/session';
import { isReading, useReceipt, useRejectReceipt } from '../api';
import ReceiptReviewForm from '../components/ReceiptReviewForm.vue';
import ReceiptStatusBadge from '../components/ReceiptStatusBadge.vue';

const route = useRoute();
const router = useRouter();
const session = useSession();

const id = computed(() => Number(route.params.id));
const receiptQuery = useReceipt(id);
const reject = useRejectReceipt();

const receipt = computed(() => receiptQuery.data.value);
const canEdit = computed(() => session.can('write'));
const isPdf = computed(() => receipt.value?.mime_type === 'application/pdf');

// A failed reading can be removed from the list.
const removeOpen = ref(false);
async function remove(): Promise<void> {
    try {
        const result = await reject.mutateAsync(id.value);
        toast.success(result.message);
        await router.push({ name: 'receipts.index' });
    } catch (error) {
        toastError(error);
    } finally {
        removeOpen.value = false;
    }
}
</script>

<template>
    <div class="mx-auto flex w-full max-w-5xl flex-col gap-4">
        <Skeleton v-if="!receipt" class="h-64 rounded-2xl" />

        <template v-else>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <h2 class="text-xl font-semibold tracking-tight">
                        {{ receipt.merchant ?? 'Tinjau struk' }}
                    </h2>
                    <ReceiptStatusBadge
                        :status="receipt.status"
                        :label="receipt.status_label"
                    />
                </div>
                <Button variant="outline" as-child>
                    <RouterLink :to="{ name: 'receipts.index' }">
                        <ScanLine class="size-4" /> Scan lagi
                    </RouterLink>
                </Button>
            </div>

            <!-- Reading -->
            <Card v-if="isReading(receipt.status)" class="rounded-2xl">
                <CardContent
                    class="flex flex-col items-center gap-3 py-10 text-center"
                    role="status"
                >
                    <Spinner class="size-6 text-primary" />
                    <p class="font-medium">Membaca struk…</p>
                    <p class="text-sm text-muted-foreground">
                        Biasanya beberapa detik. Halaman ini akan diperbarui
                        otomatis.
                    </p>
                </CardContent>
            </Card>

            <!-- Failed -->
            <Card v-else-if="receipt.status === 'failed'" class="rounded-2xl">
                <CardContent
                    class="flex flex-col items-center gap-3 py-10 text-center"
                >
                    <CircleAlert class="size-6 text-destructive" />
                    <p class="font-medium">Struk tidak terbaca</p>
                    <p class="text-sm text-muted-foreground">
                        {{
                            receipt.error ??
                            'Coba foto ulang dengan lebih jelas.'
                        }}
                    </p>
                    <div class="flex flex-wrap justify-center gap-2">
                        <Button as-child>
                            <RouterLink :to="{ name: 'transactions.create' }">
                                Ketik manual
                            </RouterLink>
                        </Button>
                        <Button
                            v-if="canEdit"
                            variant="outline"
                            @click="removeOpen = true"
                        >
                            Hapus dari daftar
                        </Button>
                    </div>
                </CardContent>
            </Card>

            <!-- Confirmed / cancelled / expired -->
            <Card
                v-else-if="receipt.status !== 'parsed'"
                class="rounded-2xl"
                data-test="receipt-closed"
            >
                <CardContent
                    class="flex flex-col items-center gap-3 py-10 text-center"
                >
                    <template v-if="receipt.status === 'confirmed'">
                        <p class="font-medium">
                            Tersimpan sebagai
                            {{ receipt.transactions?.length ?? 0 }} transaksi ·
                            {{ receipt.total_formatted }}
                        </p>
                        <Button as-child>
                            <RouterLink :to="{ name: 'transactions.index' }">
                                Lihat transaksi
                            </RouterLink>
                        </Button>
                    </template>
                    <template v-else>
                        <p class="font-medium">{{ receipt.status_label }}</p>
                        <p class="text-sm text-muted-foreground">
                            Tidak ada transaksi yang dibuat dari struk ini.
                        </p>
                    </template>
                </CardContent>
            </Card>

            <!-- Review -->
            <div
                v-else
                class="grid gap-4 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]"
            >
                <Card class="overflow-hidden rounded-2xl py-0">
                    <a
                        v-if="receipt.image_url && isPdf"
                        :href="receipt.image_url"
                        target="_blank"
                        rel="noopener"
                        class="flex flex-col items-center gap-2 p-10 text-sm text-primary"
                    >
                        <FileText class="size-8" /> Buka PDF
                    </a>
                    <a
                        v-else-if="receipt.image_url"
                        :href="receipt.image_url"
                        target="_blank"
                        rel="noopener"
                    >
                        <img
                            :src="receipt.image_url"
                            alt="Foto struk"
                            class="max-h-[32rem] w-full bg-muted object-contain"
                        />
                    </a>
                </Card>
                <Card class="rounded-2xl">
                    <CardContent>
                        <ReceiptReviewForm
                            :key="receipt.id"
                            :receipt="receipt"
                            :editable="canEdit"
                        />
                    </CardContent>
                </Card>
            </div>
        </template>

        <ConfirmDialog
            v-model:open="removeOpen"
            title="Hapus struk dari daftar?"
            description="Tidak ada transaksi yang dibuat dari struk ini."
            confirm-label="Hapus"
            :processing="reject.isPending.value"
            @confirm="remove"
        />
    </div>
</template>
