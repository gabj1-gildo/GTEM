<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import { CalendarRange, Plus } from 'lucide-vue-next';

defineEmits<{
    (e: 'open-create'): void;
}>();
</script>

<template>
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <span class="inline-flex rounded-md bg-indigo-50 p-3 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-900/40 shadow-sm">
                <CalendarRange class="h-6 w-6" />
            </span>
            <div>
                <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-2xl">
                    Gestão dos Anos Letivos & Ciclos
                </h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 sm:text-sm">
                    Configuração dos calendários municipais, definição do ano ativo oficial e controle de rematrículas.
                </p>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <BaseButton
                variant="primary"
                @click="$emit('open-create')"
            >
                <Plus class="mr-1.5 h-4 w-4" />
                Novo Ano Letivo
            </BaseButton>
        </div>
    </div>
</template>
