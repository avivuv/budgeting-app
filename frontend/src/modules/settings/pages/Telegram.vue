<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import { useApiForm } from '@/core/api';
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
import { Checkbox } from '@/core/components/ui/checkbox';
import { Label } from '@/core/components/ui/label';
import SettingsNav from '../components/SettingsNav.vue';
import TelegramLinkCard from '../components/TelegramLinkCard.vue';
import { useTelegram, type TelegramLink } from '../telegram-api';

const telegram = useTelegram();
const status = computed(() => telegram.settings.data.value?.data);
const form = useApiForm({
    notifications_enabled: true,
    auto_save: false,
    group_show_balance: false,
});
const action = useApiForm({});
const link = ref<TelegramLink | null>(null);
const purpose = ref<'private' | 'group'>('private');
watch(status, (value) => {
    if (value) Object.assign(form.values, value);
});

async function createLink(target: 'private' | 'group') {
    const result = await action.submit(() => telegram.link(target));
    if (result) {
        purpose.value = target;
        link.value = result.data;
    }
}
async function save(family: boolean) {
    const result = await form.submit((values) =>
        telegram.update(
            family
                ? {
                      auto_save: values.auto_save,
                      group_show_balance: values.group_show_balance,
                  }
                : { notifications_enabled: values.notifications_enabled },
        ),
    );
    if (result) toast.success('Pengaturan Telegram disimpan.');
}
async function unlink() {
    const result = await action.submit(() => telegram.unlink());
    if (result) {
        link.value = null;
        toast.success('Koneksi Telegram diputus.');
    }
}
async function removeGroup(id: number) {
    const result = await action.submit(() => telegram.removeGroup(id));
    if (result) toast.success('Grup diputus dari keluarga.');
}
</script>

<template>
    <div class="mx-auto grid w-full max-w-3xl gap-5">
        <PageHeading
            title="Telegram"
            description="Catat transaksi dan terima notifikasi melalui bot Telegram."
        />
        <SettingsNav />
        <p v-if="telegram.settings.isPending.value" role="status">
            Memuat pengaturan…
        </p>
        <div
            v-else-if="telegram.settings.isError.value"
            role="alert"
            class="grid justify-items-start gap-2"
        >
            <p>Pengaturan Telegram belum dapat dimuat.</p>
            <Button variant="outline" @click="telegram.settings.refetch()"
                >Coba lagi</Button
            >
        </div>
        <template v-else-if="status">
            <p
                v-if="!status.configured"
                role="status"
                class="rounded-xl border bg-muted p-4 text-sm"
            >
                Bot Telegram belum tersedia. Administrator perlu menyelesaikan
                konfigurasi bot.
            </p>
            <Card>
                <CardHeader>
                    <CardTitle class="text-base">Akun pribadi</CardTitle>
                    <CardDescription>{{
                        status.linked
                            ? 'Akun Telegram sudah terhubung.'
                            : 'Hubungkan Telegram untuk mencatat transaksi lewat chat pribadi.'
                    }}</CardDescription>
                </CardHeader>
                <CardContent class="grid gap-4">
                    <p v-if="status.bot_username" class="text-sm">
                        Bot: @{{ status.bot_username }}
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <Button
                            v-if="!status.linked"
                            :disabled="
                                !status.configured || action.processing.value
                            "
                            @click="createLink('private')"
                            >Hubungkan akun Telegram</Button
                        >
                        <Button
                            v-else
                            variant="outline"
                            :disabled="action.processing.value"
                            @click="unlink"
                            >Putuskan koneksi Telegram</Button
                        >
                        <Button
                            variant="outline"
                            :disabled="telegram.settings.isFetching.value"
                            @click="telegram.settings.refetch()"
                            >Periksa status koneksi</Button
                        >
                    </div>
                    <form
                        class="grid justify-items-start gap-3"
                        @submit.prevent="save(false)"
                    >
                        <div class="flex items-center gap-3">
                            <Checkbox
                                id="telegram-notifications"
                                v-model="form.values.notifications_enabled"
                            /><Label for="telegram-notifications"
                                >Terima notifikasi di chat pribadi</Label
                            >
                        </div>
                        <InputError
                            :message="form.errors.value.notifications_enabled"
                        />
                        <Button
                            type="submit"
                            variant="outline"
                            :disabled="form.processing.value"
                            >Simpan preferensi pribadi</Button
                        >
                    </form>
                    <p class="text-xs text-muted-foreground">
                        Gunakan /keluarga di chat bot untuk memilih keluarga.
                        Pilihan ini terpisah dari keluarga aktif di web.
                    </p>
                </CardContent>
            </Card>
            <Card v-if="status.can_manage">
                <CardHeader
                    ><CardTitle class="text-base">Grup keluarga</CardTitle
                    ><CardDescription
                        >Hubungkan grup tempat keluarga mencatat transaksi
                        bersama.</CardDescription
                    ></CardHeader
                >
                <CardContent class="grid gap-4">
                    <Button
                        class="justify-self-start"
                        :disabled="
                            !status.configured ||
                            !status.linked ||
                            action.processing.value
                        "
                        @click="createLink('group')"
                        >Buat kode grup</Button
                    >
                    <p
                        v-if="!status.linked"
                        class="text-sm text-muted-foreground"
                    >
                        Hubungkan akun pribadi sebelum menghubungkan grup.
                    </p>
                    <div
                        v-for="group in status.groups"
                        :key="group.id"
                        class="flex flex-wrap items-center justify-between gap-3 rounded-xl border p-3"
                    >
                        <p class="text-sm">
                            {{ group.title }} ·
                            {{
                                group.is_active
                                    ? 'Aktif'
                                    : 'Bot tidak aktif di grup'
                            }}
                        </p>
                        <Button
                            variant="outline"
                            :aria-label="`Putuskan grup ${group.title}`"
                            :disabled="action.processing.value"
                            @click="removeGroup(group.id)"
                            >Putuskan grup</Button
                        >
                    </div>
                    <form
                        class="grid justify-items-start gap-4"
                        @submit.prevent="save(true)"
                    >
                        <div class="flex items-center gap-3">
                            <Checkbox
                                id="telegram-auto-save"
                                v-model="form.values.auto_save"
                            /><Label for="telegram-auto-save"
                                >Simpan otomatis transaksi teks yang sudah
                                lengkap</Label
                            >
                        </div>
                        <p class="text-xs text-muted-foreground">
                            Struk selalu memerlukan konfirmasi, termasuk saat
                            opsi ini aktif.
                        </p>
                        <div class="flex items-center gap-3">
                            <Checkbox
                                id="telegram-group-balance"
                                v-model="form.values.group_show_balance"
                            /><Label for="telegram-group-balance"
                                >Tampilkan saldo lewat /saldo di grup</Label
                            >
                        </div>
                        <InputError
                            :message="
                                form.errors.value.auto_save ||
                                form.errors.value.group_show_balance
                            "
                        />
                        <Button type="submit" :disabled="form.processing.value"
                            >Simpan pengaturan keluarga</Button
                        >
                    </form>
                </CardContent>
            </Card>
            <TelegramLinkCard v-if="link" :link="link" :purpose="purpose" />
            <InputError
                role="alert"
                :message="
                    action.errors.value.general ||
                    action.errors.value.purpose ||
                    form.errors.value.general
                "
            />
        </template>
    </div>
</template>
