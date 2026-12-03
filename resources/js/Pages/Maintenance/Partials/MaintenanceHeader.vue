<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import { usePage } from '@inertiajs/vue3';
import { Droplet, Plus, Wrench } from 'lucide-vue-next';
import { computed } from 'vue';

defineEmits<{
    (e: 'open-create'): void;
    (e: 'open-oil-change'): void;
}>();

const page = usePage<any>();
const canManageMaintenance = computed(() => {
    const role = page.props.auth?.user?.role || 'atendente';
    return ['admin', 'gestor_frota', 'atendente'].includes(role);
});
</script>

<template>
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex rounded bg-amber-50 p-2 text-amber-600 dark:bg-amber-950/60 dark:text-amber-400">
                    <Wrench class="h-6 w-6" />
                </span>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                    Gestão de Manutenções & Ordens de Serviço
                </h1>
            </div>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Histórico financeiro de oficinas terceirizadas, controle de peças e radar preventivo de troca de óleo (RN-04).
            </p>
        </div>

        <div v-if="canManageMaintenance" class="flex flex-wrap items-center gap-2.5">
            <BaseButton
                variant="outline"
                @click="$emit('open-oil-change')"
            >
                <Droplet class="mr-2 h-4 w-4 text-rose-500" />
                Troca de Óleo & Filtros
            </BaseButton>

            <BaseButton
                variant="primary"
                @click="$emit('open-create')"
            >
                <Plus class="mr-2 h-4 w-4" />
                Nova Ordem de Serviço
            </BaseButton>
        </div>
    </div>
</template>
