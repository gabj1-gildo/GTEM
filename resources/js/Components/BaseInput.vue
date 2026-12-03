<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        modelValue?: string | number | null;
        label?: string;
        error?: string;
        id?: string;
        type?: string;
        placeholder?: string;
        required?: boolean;
        disabled?: boolean;
        hint?: string;
        inputmode?: 'none' | 'text' | 'decimal' | 'numeric' | 'tel' | 'search' | 'email' | 'url';
        autocomplete?: string;
        autocapitalize?: 'none' | 'sentences' | 'words' | 'characters';
    }>(),
    {
        modelValue: '',
        type: 'text',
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
    <div class="w-full max-w-full">
        <label
            v-if="label"
            :for="id"
            class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1"
        >
            {{ displayLabel }}
            <span v-if="isRequired" class="text-rose-500 font-bold ml-0.5">*</span>
        </label>
        <div class="relative w-full max-w-full">
            <input
                :id="id"
                :type="type"
                :value="modelValue"
                :placeholder="placeholder"
                :required="required"
                :disabled="disabled"
                :inputmode="inputmode"
                :autocomplete="autocomplete"
                :autocapitalize="autocapitalize"
                @input="$emit('update:modelValue', ($event.target as HTMLInputElement).value)"
                class="w-full max-w-full rounded border px-3.5 py-2.5 min-h-[44px] text-sm transition-colors focus:outline-none focus:ring-2 disabled:bg-slate-100 disabled:cursor-not-allowed dark:disabled:bg-slate-800"
                :class="[
                    error
                        ? 'border-rose-300 text-rose-900 placeholder-rose-400 focus:border-rose-500 focus:ring-rose-200 dark:border-rose-600 dark:text-rose-100 dark:focus:ring-rose-900/40'
                        : 'border-slate-300 bg-white text-slate-800 placeholder-slate-400 focus:border-indigo-500 focus:ring-indigo-100 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 dark:placeholder-slate-500 dark:focus:border-indigo-400 dark:focus:ring-indigo-900/40',
                ]"
            />
        </div>
        <p v-if="error" class="mt-1 text-xs text-rose-600 dark:text-rose-400">
            {{ error }}
        </p>
        <p v-else-if="hint" class="mt-1 text-xs text-slate-500 dark:text-slate-400">
            {{ hint }}
        </p>
    </div>
</template>
