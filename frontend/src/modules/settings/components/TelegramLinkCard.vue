<script setup lang="ts">
import { computed } from 'vue';
import { Button } from '@/core/components/ui/button';
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/core/components/ui/card';
import type { TelegramLink } from '../telegram-api';

const props = defineProps<{
    link: TelegramLink;
    purpose: 'private' | 'group';
}>();
const qr = computed(() =>
    props.link.qr_svg
        ? `data:image/svg+xml;charset=utf-8,${encodeURIComponent(props.link.qr_svg)}`
        : undefined,
);
</script>

<template>
    <Card data-test="telegram-link-code">
        <CardHeader
            ><CardTitle class="text-base">{{
                purpose === 'private'
                    ? 'Hubungkan akun pribadi'
                    : 'Hubungkan grup keluarga'
            }}</CardTitle></CardHeader
        >
        <CardContent class="grid justify-items-start gap-3">
            <template v-if="purpose === 'private' && link.url">
                <img
                    v-if="qr"
                    :src="qr"
                    alt="QR untuk menghubungkan Telegram"
                    width="200"
                    height="200"
                    class="rounded-xl bg-white"
                />
                <Button as-child
                    ><a
                        :href="link.url"
                        target="_blank"
                        rel="noopener noreferrer"
                        >Buka bot Telegram</a
                    ></Button
                >
                <p class="text-sm text-muted-foreground">
                    Buka tautan atau scan QR, lalu tekan Start di chat bot.
                </p>
            </template>
            <template v-else>
                <p class="text-sm">
                    Tambahkan bot ke grup, lalu kirim perintah berikut dari akun
                    Telegram pribadimu yang sudah terhubung:
                </p>
                <code
                    class="max-w-full rounded-lg bg-muted p-3 text-sm break-all select-all"
                    >/hubungkan {{ link.code }}</code
                >
            </template>
            <p class="text-xs text-muted-foreground">
                Kode hanya sekali pakai dan berlaku hingga
                {{ new Date(link.expires_at).toLocaleTimeString('id-ID') }}.
                Simpan kode ini untuk dirimu sendiri.
            </p>
        </CardContent>
    </Card>
</template>
