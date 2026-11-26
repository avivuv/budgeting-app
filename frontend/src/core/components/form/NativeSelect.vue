<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { ChevronDown } from '@lucide/vue';
import { cn } from '@/core/lib/utils';

/*
 * Plain select for small, fixed enums (docs/15 §8: master data uses
 * SearchableSelect instead). The border and focus ring follow the Input.
 */
defineOptions({ inheritAttrs: false });

const props = defineProps<{
    modelValue?: string | number | null;
    class?: HTMLAttributes['class'];
}>();

const emits = defineEmits<{
    (e: 'update:modelValue', value: string): void;
}>();
</script>

<template>
    <div :class="cn('relative', props.class)">
        <select
            :value="modelValue ?? ''"
            v-bind="$attrs"
            class="h-9 w-full appearance-none rounded-md border border-input bg-transparent px-3 pr-9 text-sm shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive dark:bg-input/30"
            @change="
                emits(
                    'update:modelValue',
                    ($event.target as HTMLSelectElement).value,
                )
            "
        >
            <slot />
        </select>
        <ChevronDown
            class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted-foreground"
        />
    </div>
</template>
