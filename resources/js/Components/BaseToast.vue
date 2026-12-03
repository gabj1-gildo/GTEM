<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { AlertCircle, AlertTriangle, CheckCircle2, Info, X } from 'lucide-vue-next';
import { ref, watch } from 'vue';

interface ToastItem {
    id: number;
    type: 'error' | 'success' | 'warning' | 'info';
    message: string;
}

const page = usePage();
const toasts = ref<ToastItem[]>([]);
let nextId = 1;

const addToast = (type: 'error' | 'success' | 'warning' | 'info', message: string) => {
    if (!message) return;
    // Evita duplicidade imediata
    if (toasts.value.some((t) => t.message === message)) return;

    const id = nextId++;
    toasts.value.push({ id, type, message });

    // Remove após 6 segundos (ou 8 para erros)
    const timeout = type === 'error' ? 8000 : 5000;
    setTimeout(() => {
        removeToast(id);
    }, timeout);
};

const removeToast = (id: number) => {
    toasts.value = toasts.value.filter((t) => t.id !== id);
};

// Monitora mensagens flash do Laravel
watch(
    () => page.props.flash as any,
    (flash) => {
        if (!flash) return;
        if (flash.error) addToast('error', flash.error);
        if (flash.success) addToast('success', flash.success);
        if (flash.warning) addToast('warning', flash.warning);
        if (flash.info) addToast('info', flash.info);
    },
    { deep: true, immediate: true }
);

const getToastConfig = (type: string) => {
    switch (type) {
        case 'error':
            return {
                icon: AlertCircle,
                bgClass: 'bg-white border-rose-300 text-slate-800 dark:bg-slate-900 dark:border-rose-700 dark:text-slate-100',
                barClass: 'bg-rose-500',
                iconClass: 'text-rose-500 bg-rose-50 dark:bg-rose-950/60',
                title: 'Atenção / Erro',
            };
        case 'warning':
            return {
                icon: AlertTriangle,
                bgClass: 'bg-white border-amber-300 text-slate-800 dark:bg-slate-900 dark:border-amber-700 dark:text-slate-100',
                barClass: 'bg-amber-500',
                iconClass: 'text-amber-500 bg-amber-50 dark:bg-amber-950/60',
                title: 'Aviso',
            };
        case 'success':
            return {
                icon: CheckCircle2,
                bgClass: 'bg-white border-emerald-300 text-slate-800 dark:bg-slate-900 dark:border-emerald-700 dark:text-slate-100',
                barClass: 'bg-emerald-500',
                iconClass: 'text-emerald-500 bg-emerald-50 dark:bg-emerald-950/60',
                title: 'Sucesso',
            };
        default:
            return {
                icon: Info,
                bgClass: 'bg-white border-sky-300 text-slate-800 dark:bg-slate-900 dark:border-sky-700 dark:text-slate-100',
                barClass: 'bg-sky-500',
                iconClass: 'text-sky-500 bg-sky-50 dark:bg-sky-950/60',
                title: 'Informação',
            };
    }
};
</script>

<template>
    <div
        aria-live="assertive"
        class="pointer-events-none fixed inset-0 z-100 flex items-start justify-end px-4 py-6 sm:p-6"
    >
        <div class="flex w-full flex-col items-end space-y-3 sm:max-w-md">
            <TransitionGroup
                enter-active-class="transform ease-out duration-300 transition"
                enter-from-class="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-4"
                enter-to-class="translate-y-0 opacity-100 sm:translate-x-0"
                leave-active-class="transition ease-in duration-200"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0 scale-95"
            >
                <div
                    v-for="toast in toasts"
                    :key="toast.id"
                    class="pointer-events-auto relative flex w-full overflow-hidden rounded-lg border shadow-lg backdrop-blur-xs transition"
                    :class="getToastConfig(toast.type).bgClass"
                >
                    <!-- Barra de destaque vertical à esquerda -->
                    <div
                        class="w-1.5 shrink-0"
                        :class="getToastConfig(toast.type).barClass"
                    />

                    <div class="flex flex-1 items-start gap-3 p-3.5">
                        <!-- Ícone -->
                        <span
                            class="inline-flex shrink-0 rounded-md p-1.5"
                            :class="getToastConfig(toast.type).iconClass"
                        >
                            <component
                                :is="getToastConfig(toast.type).icon"
                                class="h-4 w-4"
                            />
                        </span>

                        <!-- Mensagem -->
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-bold text-slate-900 dark:text-white">
                                {{ getToastConfig(toast.type).title }}
                            </p>
                            <p class="mt-0.5 text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                                {{ toast.message }}
                            </p>
                        </div>

                        <!-- Botão Fechar -->
                        <button
                            type="button"
                            class="shrink-0 rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                            @click="removeToast(toast.id)"
                        >
                            <X class="h-4 w-4" />
                        </button>
                    </div>
                </div>
            </TransitionGroup>
        </div>
    </div>
</template>
