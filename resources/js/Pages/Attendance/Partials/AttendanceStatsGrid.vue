<script setup lang="ts">
import StatWidget from '@/Components/StatWidget.vue';
import type { AttendanceDailyStats } from '@/types/attendance';
import { AlertTriangle, CheckCircle2, Percent, Users, XCircle } from 'lucide-vue-next';

defineProps<{
    stats: AttendanceDailyStats;
}>();
</script>

<template>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <StatWidget
            title="Total na Rota"
            :value="stats.total_alunos"
            description="Alunos com vaga ativa nesta linha"
            variant="indigo"
        >
            <template #icon>
                <Users class="h-5 w-5" />
            </template>
        </StatWidget>

        <StatWidget
            title="Presentes Hoje"
            :value="stats.presentes"
            description="Embarques confirmados"
            variant="emerald"
        >
            <template #icon>
                <CheckCircle2 class="h-5 w-5" />
            </template>
        </StatWidget>

        <StatWidget
            title="Ausências Hoje"
            :value="stats.ausentes"
            description="Faltas registradas na viagem"
            variant="rose"
        >
            <template #icon>
                <XCircle class="h-5 w-5" />
            </template>
        </StatWidget>

        <StatWidget
            title="Risco de Evasão (RN-03)"
            :value="stats.alertas_evasao_rn03"
            description="Alunos com 10+ faltas consecutivas"
            variant="amber"
        >
            <template #icon>
                <AlertTriangle class="h-5 w-5" />
            </template>
        </StatWidget>
    </div>
</template>
