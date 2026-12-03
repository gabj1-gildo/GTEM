<script setup lang="ts">
import StatWidget from '@/Components/StatWidget.vue';
import type { PlanningStats } from '@/types/planejamento-escala';
import { AlertTriangle, CalendarCheck, CheckCircle2, UserCheck, Users } from 'lucide-vue-next';

defineProps<{
    stats: PlanningStats;
}>();
</script>

<template>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <StatWidget
            title="Escalas no Período"
            :value="stats.total_escalas"
            description="Dias e rotas ativas mapeadas"
            variant="indigo"
        >
            <template #icon>
                <CalendarCheck class="h-5 w-5" />
            </template>
        </StatWidget>

        <StatWidget
            title="Titulares Confirmados"
            :value="stats.total_titulares"
            description="Condutores regulares sem impedimento"
            variant="emerald"
        >
            <template #icon>
                <UserCheck class="h-5 w-5" />
            </template>
        </StatWidget>

        <StatWidget
            title="Substitutos Escalados"
            :value="stats.total_substitutos"
            description="Alocados por CNH/afastamento de titular"
            variant="amber"
        >
            <template #icon>
                <Users class="h-5 w-5" />
            </template>
        </StatWidget>

        <StatWidget
            title="Pendentes de Motorista"
            :value="stats.total_pendentes"
            description="Exigem ação manual da SEMED"
            :variant="stats.total_pendentes > 0 ? 'rose' : 'slate'"
        >
            <template #icon>
                <AlertTriangle class="h-5 w-5" />
            </template>
        </StatWidget>
    </div>
</template>
