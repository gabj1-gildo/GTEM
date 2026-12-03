<script setup lang="ts">
import BaseButton from './BaseButton.vue';

withDefaults(
    defineProps<{
        title: string;
        description?: string;
        actionLabel?: string;
    }>(),
    {}
);

defineEmits<{
    (e: 'action'): void;
}>();
</script>

<template>
    <div
        class="flex flex-col items-center justify-center rounded-md border border-dashed border-slate-300 p-12 text-center dark:border-slate-700"
    >
        <div class="rounded-full bg-slate-100 p-4 text-slate-500 dark:bg-slate-800 dark:text-slate-400 mb-3">
            <slot name="icon">
                <svg
                    class="h-8 w-8"
                    xmlns="http://www.w3.org/2000/svg"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke-width="1.5"
                    stroke="currentColor"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M2.25 13.5h3.86a2.25 2.25 0 012.012 1.244l.256.512a2.25 2.25 0 002.013 1.244h3.218a2.25 2.25 0 002.013-1.244l.256-.512a2.25 2.25 0 012.013-1.244h3.859m-19.5.338V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18v-4.162c0-.224-.034-.447-.1-.661L19.24 5.338a2.25 2.25 0 00-2.15-1.588H6.911a2.25 2.25 0 00-2.15 1.588L2.35 13.177a2.25 2.25 0 00-.1.661z"
                    />
                </svg>
            </slot>
        </div>
        <h3 class="text-base font-semibold text-slate-900 dark:text-white">
            {{ title }}
        </h3>
        <p v-if="description" class="mt-1 max-w-sm text-sm text-slate-500 dark:text-slate-400">
            {{ description }}
        </p>
        <div v-if="actionLabel" class="mt-5">
            <BaseButton variant="primary" @click="$emit('action')">
                {{ actionLabel }}
            </BaseButton>
        </div>
    </div>
</template>
