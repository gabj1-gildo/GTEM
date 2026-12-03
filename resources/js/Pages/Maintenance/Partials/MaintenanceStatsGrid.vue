<script setup lang="ts">
import StatWidget from '@/Components/StatWidget.vue';
import { useFormatters } from '@/Composables/useFormatters';
import type { MaintenanceStats } from '@/types/maintenance';
import { AlertTriangle, CheckCircle2, CircleDollarSign, Wrench } from 'lucide-vue-next';

defineProps<{
    stats: MaintenanceStats;
}>();

const { formatCurrency } = useFormatters();
</script>

<template>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <StatWidget
            title="Total Investido na Frota"
            :value="formatCurrency(stats.total_investido)"
            :description="`Acumulado histórico nas ${stats.total_ordens} ordens`"
            variant="indigo"
        >
            <template #icon>
                <CircleDollarSign class="h-5 w-5" />
            </template>
        </StatWidget>

        <StatWidget
            title="Ordens de Manutenção"
            :value="stats.total_ordens"
            :description="`${stats.total_preventivas} preventivas • ${stats.total_corretivas} corretivas`"
            variant="emerald"
        >
            <template #icon>
                <Wrench class="h-5 w-5" />
            </template>
        </StatWidget>

        <StatWidget
            title="Manutenções Preventivas"
            :value="stats.total_preventivas"
            description="Revisões de óleo, suspensão e freios"
            variant="slate"
        >
            <template #icon>
                <CheckCircle2 class="h-5 w-5" />
            </template>
        </StatWidget>

        <StatWidget
            title="Alerta de Troca de Óleo"
            :value="stats.alertas_oleo"
            :description="`${stats.oleo_vencidos ?? 0} vencido(s) • ${stats.oleo_atencao ?? 0} próximo(s) da troca`"
            variant="rose"
        >
            <template #icon>
                <AlertTriangle class="h-5 w-5" />
            </template>
        </StatWidget>
    </div>
</template>
