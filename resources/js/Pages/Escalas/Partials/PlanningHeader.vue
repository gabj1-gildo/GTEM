<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import type { PlanningPeriod } from '@/types/planejamento-escala';
import { usePage } from '@inertiajs/vue3';
import { Calendar, CalendarPlus, Users } from 'lucide-vue-next';
import { computed } from 'vue';

defineProps<{
    periodo: PlanningPeriod;
}>();

defineEmits<{
    (e: 'open-generate'): void;
    (e: 'open-substitute-period'): void;
}>();

const page = usePage<any>();
const canManagePlanning = computed(() => {
    const role = page.props.auth?.user?.role || 'atendente';
    return ['admin', 'atendente'].includes(role);
});
</script>

<template>
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex rounded bg-blue-50 p-2 text-blue-600 dark:bg-blue-950/60 dark:text-blue-400">
                    <Calendar class="h-6 w-6" />
                </span>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-2">
                        <span>Planejamento de Linhas & Escalas</span>
                        <span class="text-base font-semibold text-blue-600 dark:text-blue-400 font-mono">
                            • {{ periodo.rotulo }}
                        </span>
                    </h1>
                </div>
            </div>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Escalação automatizada de condutores titulares, radar de impedimentos (RN-05/RN-06) e substituição inteligente de motoristas.
            </p>
        </div>

        <div v-if="canManagePlanning" class="flex flex-wrap items-center gap-2.5">
            <BaseButton
                variant="outline"
                @click="$emit('open-substitute-period')"
            >
                <Users class="mr-2 h-4 w-4 text-amber-500" />
                Substituir Condutor em Período
            </BaseButton>

            <BaseButton
                variant="primary"
                @click="$emit('open-generate')"
            >
                <CalendarPlus class="mr-2 h-4 w-4" />
                Planejar / Gerar Escalas em Lote
            </BaseButton>
        </div>
    </div>
</template>
