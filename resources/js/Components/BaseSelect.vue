<script setup lang="ts">
import { computed } from 'vue';

interface Option {
    value: string | number;
    label: string;
}

const props = withDefaults(
    defineProps<{
        modelValue?: string | number | null;
        options: Option[];
        label?: string;
        error?: string;
        id?: string;
        placeholder?: string;
        required?: boolean;
        disabled?: boolean;
    }>(),
    {
        modelValue: '',
        required: false,
        disabled: false,
    }
);

defineEmits<{
    (e: 'update:modelValue', value: string | number): void;
}>();

const isRequired = computed(() => props.required || (typeof props.label === 'string' && props.label.includes('*')));

const displayLabel = computed(() => {
    if (!props.label) return '';
    return props.label.replace(/\s*\*+\s*$/, '').trim();
});
</script>

<template>
    <div class="w-full">
        <label
            v-if="label"
            :for="id"
            class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1"
        >
            {{ displayLabel }}
            <span v-if="isRequired" class="text-rose-500 font-bold ml-0.5">*</span>
        </label>
        <select
            :id="id"
            :value="modelValue"
            :required="required"
            :disabled="disabled"
            @change="$emit('update:modelValue', ($event.target as HTMLSelectElement).value)"
            class="w-full rounded border text-sm transition-colors focus:outline-none focus:ring-2 disabled:bg-slate-100 disabled:cursor-not-allowed dark:disabled:bg-slate-800"
            :class="[
                error
                    ? 'border-rose-300 text-rose-900 focus:border-rose-500 focus:ring-rose-200 dark:border-rose-600 dark:text-rose-100 dark:focus:ring-rose-900/40'
                    : 'border-slate-300 bg-white text-slate-800 focus:border-indigo-500 focus:ring-indigo-100 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 dark:focus:border-indigo-400 dark:focus:ring-indigo-900/40',
            ]"
        >
            <option v-if="placeholder" value="" disabled selected>
                {{ placeholder }}
            </option>
            <option v-for="opt in options" :key="opt.value" :value="opt.value">
                {{ opt.label }}
            </option>
        </select>
        <p v-if="error" class="mt-1 text-xs text-rose-600 dark:text-rose-400">
            {{ error }}
        </p>
    </div>
</template>
