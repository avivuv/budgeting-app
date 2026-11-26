<script setup lang="ts">
import { computed, ref } from 'vue';
import {
    Archive,
    ArchiveRestore,
    Combine,
    MoreVertical,
    Pencil,
    Plus,
    Trash2,
} from '@lucide/vue';
import { toast } from 'vue-sonner';
import { ApiError } from '@/core/api';
import InputError from '@/core/components/form/InputError.vue';
import { Badge } from '@/core/components/ui/badge';
import { Button } from '@/core/components/ui/button';
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/core/components/ui/card';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/core/components/ui/dropdown-menu';
import { Skeleton } from '@/core/components/ui/skeleton';
import { useSession } from '@/core/stores/session';
import { useArchiveCategory, useCategories, useDeleteCategory } from '../api';
import type { Category, CategoryType } from '../api';
import CategoryFormDialog from '../components/CategoryFormDialog.vue';
import CategoryMergeDialog from '../components/CategoryMergeDialog.vue';

/*
 * Category tree (M4): two levels (BR-E01), one card per type. Owner/admin
 * manage them (BR-B09); a category in use is archived or merged, not deleted
 * (BR-E03).
 */
const session = useSession();
const { data, isPending, isError } = useCategories();
const archive = useArchiveCategory();
const remove = useDeleteCategory();

const canManage = computed(() => session.can('manage'));

const groups = [
    { type: 'expense' as CategoryType, title: 'Pengeluaran' },
    { type: 'income' as CategoryType, title: 'Pemasukan' },
];

const formOpen = ref(false);
const mergeOpen = ref(false);
const editing = ref<Category | null>(null);
const merging = ref<Category | null>(null);
const defaultType = ref<CategoryType>('expense');
const error = ref<string | null>(null);

const parents = computed(
    () =>
        ({
            expense: data.value?.expense ?? [],
            income: data.value?.income ?? [],
        }) satisfies Record<CategoryType, Category[]>,
);

const candidates = computed(() =>
    merging.value ? (data.value?.[merging.value.type] ?? []) : [],
);

function openCreate(type: CategoryType): void {
    editing.value = null;
    defaultType.value = type;
    formOpen.value = true;
}

function openEdit(category: Category): void {
    editing.value = category;
    defaultType.value = category.type;
    formOpen.value = true;
}

function openMerge(category: Category): void {
    merging.value = category;
    mergeOpen.value = true;
}

async function setArchived(
    category: Category,
    archived: boolean,
): Promise<void> {
    try {
        await archive.mutateAsync({ id: category.id, archived });
        toast.success(
            archived ? 'Kategori diarsipkan.' : 'Kategori diaktifkan kembali.',
        );
    } catch (caught) {
        notify(caught);
    }
}

async function destroy(category: Category): Promise<void> {
    if (!window.confirm(`Hapus kategori "${category.name}"?`)) {
        return;
    }

    error.value = null;

    try {
        await remove.mutateAsync(category.id);
        toast.success('Kategori dihapus.');
    } catch (caught) {
        notify(caught);
    }
}

/** BR-E01/E03 refusals (422) carry the message; other errors get a toast. */
function notify(caught: unknown): void {
    if (caught instanceof ApiError) {
        if (caught.status === 422) {
            error.value = caught.message;

            return;
        }

        error.value = null;

        return;
    }

    throw caught;
}
</script>

<template>
    <div class="space-y-0.5">
        <h2 class="text-xl font-semibold tracking-tight">Kategori</h2>
        <p class="text-sm text-muted-foreground">
            Kelompokkan transaksi agar laporan mudah dibaca. Maksimal dua
            tingkat.
        </p>
    </div>

    <InputError :message="error ?? undefined" />

    <Skeleton v-if="isPending" class="h-64 rounded-2xl" />

    <p v-else-if="isError" class="text-sm text-destructive">
        Kategori tidak bisa dimuat. Coba muat ulang halaman.
    </p>

    <div v-else class="grid gap-6 lg:grid-cols-2">
        <Card v-for="group in groups" :key="group.type">
            <CardHeader class="flex flex-row items-center justify-between">
                <CardTitle class="flex items-center gap-2">
                    <span
                        class="size-2.5 rounded-full"
                        :class="
                            group.type === 'expense'
                                ? 'bg-expense'
                                : 'bg-income'
                        "
                    />
                    {{ group.title }}
                </CardTitle>
                <Button
                    v-if="canManage"
                    size="sm"
                    variant="outline"
                    :aria-label="`Tambah kategori ${group.title.toLowerCase()}`"
                    @click="openCreate(group.type)"
                >
                    <Plus class="size-4" /> Tambah
                </Button>
            </CardHeader>
            <CardContent class="flex flex-col divide-y">
                <p
                    v-if="!data?.[group.type].length"
                    class="py-4 text-sm text-muted-foreground"
                >
                    Belum ada kategori {{ group.title.toLowerCase() }}.
                </p>

                <div
                    v-for="category in data?.[group.type] ?? []"
                    :key="category.id"
                    class="py-2"
                >
                    <div class="flex items-center gap-3">
                        <span
                            class="size-3 shrink-0 rounded-full"
                            :style="{
                                backgroundColor: category.color ?? undefined,
                            }"
                            :class="{ 'bg-muted': !category.color }"
                        />
                        <div class="min-w-0 flex-1">
                            <p
                                class="truncate font-medium"
                                :class="{
                                    'text-muted-foreground line-through':
                                        category.is_archived,
                                }"
                                :data-test="`category-${category.id}`"
                            >
                                {{ category.name }}
                            </p>
                            <p
                                v-if="category.keywords.length"
                                class="truncate text-xs text-muted-foreground"
                            >
                                {{ category.keywords.join(', ') }}
                            </p>
                        </div>
                        <Badge v-if="category.is_archived" variant="secondary">
                            Diarsipkan
                        </Badge>
                        <DropdownMenu v-if="canManage">
                            <DropdownMenuTrigger as-child>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="size-8"
                                    :aria-label="`Aksi kategori ${category.name}`"
                                >
                                    <MoreVertical class="size-4" />
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end">
                                <DropdownMenuItem @click="openEdit(category)">
                                    <Pencil class="size-4" /> Ubah
                                </DropdownMenuItem>
                                <DropdownMenuItem
                                    @click="
                                        setArchived(
                                            category,
                                            !category.is_archived,
                                        )
                                    "
                                >
                                    <component
                                        :is="
                                            category.is_archived
                                                ? ArchiveRestore
                                                : Archive
                                        "
                                        class="size-4"
                                    />
                                    {{
                                        category.is_archived
                                            ? 'Aktifkan'
                                            : 'Arsipkan'
                                    }}
                                </DropdownMenuItem>
                                <DropdownMenuItem
                                    v-if="!category.children?.length"
                                    @click="openMerge(category)"
                                >
                                    <Combine class="size-4" /> Gabungkan
                                </DropdownMenuItem>
                                <DropdownMenuSeparator />
                                <DropdownMenuItem
                                    class="text-destructive"
                                    @click="destroy(category)"
                                >
                                    <Trash2 class="size-4" /> Hapus
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </div>

                    <div
                        v-for="child in category.children ?? []"
                        :key="child.id"
                        class="mt-1 ml-6 flex items-center gap-3 border-l pl-3"
                    >
                        <p
                            class="min-w-0 flex-1 truncate text-sm"
                            :class="{
                                'text-muted-foreground line-through':
                                    child.is_archived,
                            }"
                            :data-test="`category-${child.id}`"
                        >
                            {{ child.name }}
                        </p>
                        <DropdownMenu v-if="canManage">
                            <DropdownMenuTrigger as-child>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="size-7"
                                    :aria-label="`Aksi sub-kategori ${child.name}`"
                                >
                                    <MoreVertical class="size-4" />
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end">
                                <DropdownMenuItem @click="openEdit(child)">
                                    <Pencil class="size-4" /> Ubah
                                </DropdownMenuItem>
                                <DropdownMenuItem
                                    @click="
                                        setArchived(child, !child.is_archived)
                                    "
                                >
                                    <component
                                        :is="
                                            child.is_archived
                                                ? ArchiveRestore
                                                : Archive
                                        "
                                        class="size-4"
                                    />
                                    {{
                                        child.is_archived
                                            ? 'Aktifkan'
                                            : 'Arsipkan'
                                    }}
                                </DropdownMenuItem>
                                <DropdownMenuItem @click="openMerge(child)">
                                    <Combine class="size-4" /> Gabungkan
                                </DropdownMenuItem>
                                <DropdownMenuSeparator />
                                <DropdownMenuItem
                                    class="text-destructive"
                                    @click="destroy(child)"
                                >
                                    <Trash2 class="size-4" /> Hapus
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>

    <template v-if="data">
        <CategoryFormDialog
            v-model:open="formOpen"
            :category="editing"
            :default-type="defaultType"
            :parents="parents"
        />
        <CategoryMergeDialog
            v-model:open="mergeOpen"
            :category="merging"
            :candidates="candidates"
        />
    </template>
</template>
