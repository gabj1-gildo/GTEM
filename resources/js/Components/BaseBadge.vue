<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        variant?: 'success' | 'warning' | 'danger' | 'info' | 'neutral';
        dot?: boolean;
    }>(),
    {
        variant: 'neutral',
        dot: false,
    }
);

const classes = computed(() => {
    switch (props.variant) {
        case 'success':
            return 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-950/40 dark:text-emerald-300';
        case 'warning':
            return 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-950/40 dark:text-amber-300';
        case 'danger':
            return 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20 dark:bg-rose-950/40 dark:text-rose-300';
        case 'info':
            return 'bg-sky-50 text-sky-700 ring-1 ring-inset ring-sky-600/20 dark:bg-sky-950/40 dark:text-sky-300';
        default:
            return 'bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-500/20 dark:bg-slate-800 dark:text-slate-300';
    }
});

const dotClasses = computed(() => {
    switch (props.variant) {
        case 'success':
            return 'bg-emerald-500';
        case 'warning':
            return 'bg-amber-500 animate-pulse';
        case 'danger':
            return 'bg-rose-500 animate-ping';
        case 'info':
            return 'bg-sky-500';
        default:
            return 'bg-slate-400';
    }
});
</script>

<template>
    <span
        class="inline-flex items-center gap-1.5 rounded-md px-2.5 py-0.5 text-xs font-medium tracking-wide transition-colors"
        :class="classes"
    >
        <span v-if="dot" class="h-1.5 w-1.5 rounded-full" :class="dotClasses" />
        <slot />
    </span>
</template>
