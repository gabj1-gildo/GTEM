<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import { Fuel, Plus } from 'lucide-vue-next';

defineEmits<{
    (e: 'open-create'): void;
}>();
</script>

<template>
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex rounded bg-blue-50 p-2 text-blue-600 dark:bg-blue-950/60 dark:text-blue-400">
                    <Fuel class="h-6 w-6" />
                </span>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                    Controle de Abastecimentos & Combustível
                </h1>
            </div>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Registro detalhado de combustível, consumo médio por veículo (KM/L) e atualização automática de odômetros.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <BaseButton
                variant="primary"
                @click="$emit('open-create')"
            >
                <Plus class="mr-2 h-4 w-4" />
                Registrar Abastecimento
            </BaseButton>
        </div>
    </div>
</template>
