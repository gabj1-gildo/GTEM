<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        title: string;
        value: string | number;
        description?: string;
        variant?: 'indigo' | 'emerald' | 'amber' | 'rose' | 'slate' | 'blue';
    }>(),
    {
        variant: 'blue',
    }
);

const isLongValue = computed(() => String(props.value).length > 8);

const iconWrapperClasses = computed(() => {
    switch (props.variant) {
        case 'emerald':
            return 'bg-emerald-50 text-emerald-600 dark:bg-emerald-900/50 dark:text-emerald-300';
        case 'amber':
            return 'bg-amber-50 text-amber-600 dark:bg-amber-900/50 dark:text-amber-300';
        case 'rose':
            return 'bg-rose-50 text-rose-600 dark:bg-rose-900/50 dark:text-rose-300';
        case 'slate':
            return 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200';
        case 'indigo':
            return 'bg-indigo-50 text-indigo-600 dark:bg-indigo-900/50 dark:text-indigo-300';
        default:
            return 'bg-blue-50 text-blue-600 dark:bg-blue-900/50 dark:text-blue-300';
    }
});
</script>

<template>
    <div
        class="relative overflow-hidden rounded-md border border-slate-200/90 bg-white p-5 shadow-[0_1px_3px_rgba(0,0,0,0.04)] transition-all hover:shadow-md dark:border-slate-700/80 dark:bg-slate-900"
    >
        <div class="flex items-center gap-4">
            <div class="h-12 w-12 rounded shrink-0 flex items-center justify-center" :class="iconWrapperClasses">
                <slot name="icon" />
            </div>
            <div class="flex-1 min-w-0">
                <span class="block text-xs font-semibold text-slate-600 dark:text-slate-300">
                    {{ title }}
                </span>
                <div
                    class="font-extrabold tracking-tight text-slate-900 dark:text-white mt-0.5 leading-tight whitespace-nowrap"
                    :class="isLongValue ? 'text-lg sm:text-xl xl:text-2xl' : 'text-3xl'"
                >
                    {{ value }}
                </div>
                <p v-if="description" class="mt-1 text-xs text-slate-500 dark:text-slate-400 font-normal">
                    {{ description }}
                </p>
            </div>
        </div>
    </div>
</template>
