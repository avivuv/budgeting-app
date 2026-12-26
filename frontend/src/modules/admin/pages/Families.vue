<script setup lang="ts">
import { computed, ref } from 'vue';
import { Button } from '@/core/components/ui/button';
import { Card, CardContent } from '@/core/components/ui/card';
import { Input } from '@/core/components/ui/input';
import { Label } from '@/core/components/ui/label';
import NativeSelect from '@/core/components/form/NativeSelect.vue';
import { useAdminFamilies, type AdminFamily } from '../api';
import FamilyAdminDialog from '../components/FamilyAdminDialog.vue';

const search = ref('');
const status = ref('');
const filters = ref({ search: '', status: '', page: 1 });
const families = useAdminFamilies(filters);
const rows = computed(() => families.data.value?.data ?? []);
const editing = ref<AdminFamily | null>(null);
const dialogOpen = ref(false);

function filter() {
    filters.value = {
        search: search.value.trim(),
        status: status.value,
        page: 1,
    };
}

function edit(family: AdminFamily) {
    editing.value = family;
    dialogOpen.value = true;
}
</script>

<template>
    <div class="mx-auto grid w-full max-w-5xl gap-5">
        <div>
            <h1 class="text-2xl font-bold">Super Admin</h1>
            <p class="text-sm text-muted-foreground">
                Kelola kuota scan dan akses seluruh keluarga.
            </p>
        </div>
        <form class="flex flex-wrap items-end gap-3" @submit.prevent="filter">
            <div class="grid min-w-48 flex-1 gap-2">
                <Label for="admin-search">Cari keluarga</Label>
                <Input
                    id="admin-search"
                    v-model="search"
                    placeholder="Nama atau slug keluarga"
                    maxlength="100"
                />
            </div>
            <div class="grid gap-2">
                <Label for="admin-status">Status</Label>
                <NativeSelect id="admin-status" v-model="status">
                    <option value="">Semua status</option>
                    <option value="active">Aktif</option>
                    <option value="suspended">Ditangguhkan</option>
                </NativeSelect>
            </div>
            <Button type="submit">Cari</Button>
        </form>
        <p v-if="families.isPending.value" role="status">Memuat keluarga…</p>
        <div
            v-else-if="families.isError.value"
            role="alert"
            class="grid justify-items-start gap-2"
        >
            <p>Daftar keluarga belum dapat dimuat.</p>
            <Button variant="outline" @click="families.refetch()"
                >Coba lagi</Button
            >
        </div>
        <template v-else>
            <p
                v-if="rows.length === 0"
                class="py-8 text-center text-muted-foreground"
            >
                Tidak ada keluarga yang sesuai pencarian.
            </p>
            <Card
                v-for="family in rows"
                :key="family.id"
                data-test="admin-family-row"
            >
                <CardContent
                    class="flex flex-wrap items-center justify-between gap-4 pt-5"
                >
                    <div class="min-w-0">
                        <h2 class="font-semibold wrap-break-word">
                            {{ family.name }}
                        </h2>
                        <p class="text-sm text-muted-foreground">
                            {{ family.slug }} ·
                            {{ family.members_count }} anggota
                        </p>
                        <p class="mt-2 text-sm">
                            Kuota {{ family.receipt_quota_monthly }} scan/bulan
                            ·
                            <span
                                :class="
                                    family.suspended_at
                                        ? 'text-destructive'
                                        : 'text-muted-foreground'
                                "
                                >{{
                                    family.suspended_at
                                        ? 'Ditangguhkan'
                                        : 'Aktif'
                                }}</span
                            >
                        </p>
                    </div>
                    <Button
                        variant="outline"
                        :aria-label="`Kelola ${family.name}`"
                        @click="edit(family)"
                        >Kelola</Button
                    >
                </CardContent>
            </Card>
            <div
                v-if="families.data.value"
                class="flex items-center justify-between gap-2"
            >
                <Button
                    variant="outline"
                    :disabled="filters.page <= 1"
                    @click="filters = { ...filters, page: filters.page - 1 }"
                    >Sebelumnya</Button
                >
                <p class="text-sm text-muted-foreground">
                    Halaman {{ filters.page }}
                </p>
                <Button
                    variant="outline"
                    :disabled="!families.data.value.links.next"
                    @click="filters = { ...filters, page: filters.page + 1 }"
                    >Berikutnya</Button
                >
            </div>
        </template>
        <FamilyAdminDialog
            v-if="editing && dialogOpen"
            :key="editing.id"
            v-model:open="dialogOpen"
            :family="editing"
        />
    </div>
</template>
