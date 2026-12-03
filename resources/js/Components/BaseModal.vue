<script setup lang="ts">
import { onMounted, onUnmounted, watch } from 'vue';

const props = withDefaults(
    defineProps<{
        show: boolean;
        title?: string;
        maxWidth?: 'sm' | 'md' | 'lg' | 'xl' | '2xl' | '3xl' | '4xl' | '5xl';
    }>(),
    {
        show: false,
        maxWidth: 'lg',
    }
);

const emit = defineEmits<{
    (e: 'close'): void;
}>();

const handleKeyDown = (e: KeyboardEvent) => {
    if (e.key === 'Escape' && props.show) {
        emit('close');
    }
};

watch(
    () => props.show,
    (isOpen) => {
        if (isOpen) {
            document.body.style.overflow = 'hidden';
        } else {
            document.body.style.overflow = '';
        }
    }
);

onMounted(() => {
    document.addEventListener('keydown', handleKeyDown);
});

onUnmounted(() => {
    document.removeEventListener('keydown', handleKeyDown);
    document.body.style.overflow = '';
});
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="ease-out duration-200"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="ease-in duration-150"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="show"
                class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-5 md:p-6 overflow-hidden"
            >
                <!-- Backdrop -->
                <div
                    class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"
                    @click="emit('close')"
                />

                <!-- Dialog Panel (delimitado na altura máxima da tela com flex-col) -->
                <div
                    class="relative w-full max-h-[calc(100dvh-1.5rem)] sm:max-h-[calc(100dvh-3rem)] flex flex-col transform rounded-md bg-white shadow-2xl transition-all dark:bg-slate-900 border border-slate-200 dark:border-slate-800 my-auto"
                    :class="{
                        'max-w-sm': maxWidth === 'sm',
                        'max-w-md': maxWidth === 'md',
                        'max-w-lg': maxWidth === 'lg',
                        'max-w-xl': maxWidth === 'xl',
                        'max-w-2xl': maxWidth === '2xl',
                        'max-w-3xl': maxWidth === '3xl',
                        'max-w-4xl': maxWidth === '4xl',
                        'max-w-5xl': maxWidth === '5xl',
                    }"
                >
                    <!-- Header Fixo no Topo do Modal -->
                    <div
                        v-if="title || $slots.header || $slots.title"
                        class="shrink-0 flex items-center justify-between border-b border-slate-100 px-5 py-3 dark:border-slate-800 bg-white dark:bg-slate-900 z-10"
                    >
                        <slot name="header">
                            <slot name="title">
                                <h3 class="text-base font-bold text-slate-900 dark:text-white">
                                    {{ title }}
                                </h3>
                            </slot>
                        </slot>
                        <button
                            type="button"
                            class="rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                            title="Fechar modal (Esc)"
                            @click="emit('close')"
                        >
                            <svg
                                class="h-5 w-5"
                                xmlns="http://www.w3.org/2000/svg"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke-width="1.5"
                                stroke="currentColor"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M6 18L18 6M6 6l12 12"
                                />
                            </svg>
                        </button>
                    </div>

                    <!-- Corpo com Scroll Interno Garantido (Otimizado sem áreas inutilizadas) -->
                    <div class="flex-1 overflow-y-auto px-5 py-4 overscroll-contain">
                        <slot />
                    </div>

                    <!-- Footer Fixo na Base do Modal (Compacto e objetivo) -->
                    <div
                        v-if="$slots.footer"
                        class="shrink-0 flex items-center justify-end gap-2 border-t border-slate-100 bg-slate-50/50 px-5 py-2.5 dark:border-slate-800 dark:bg-slate-900/50 z-10"
                    >
                        <slot name="footer" />
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
