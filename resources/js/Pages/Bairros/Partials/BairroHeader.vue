<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import { usePage } from '@inertiajs/vue3';
import { MapPin, Plus } from 'lucide-vue-next';
import { computed } from 'vue';

defineEmits<{
    (e: 'open-create'): void;
}>();

const page = usePage<any>();
const canManageBairros = computed(() => {
    const role = page.props.auth?.user?.role || 'atendente';
    return ['admin', 'atendente'].includes(role);
});
</script>

<template>
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex rounded-lg bg-indigo-50 p-2.5 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-400">
                    <MapPin class="h-6 w-6" />
                </span>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                    Bairros & Comunidades Rurais
                </h1>
            </div>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Divisão territorial de Pirapora/MG para zoneamento escolar, definição de itinerários e alocação de rotas de transporte.
            </p>
        </div>

        <div v-if="canManageBairros" class="flex items-center gap-3">
            <BaseButton
                variant="primary"
                size="sm"
                @click="$emit('open-create')"
            >
                <Plus class="mr-1.5 h-4 w-4" />
                Nova Comunidade / Bairro
            </BaseButton>
        </div>
    </div>
</template>
