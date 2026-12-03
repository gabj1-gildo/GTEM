<script setup lang="ts">
import StatWidget from '@/Components/StatWidget.vue';
import type { RematriculaStats } from '@/types/rematricula-admin';
import { AlertCircle, CheckCircle2, Clock, Users } from 'lucide-vue-next';

defineProps<{
    stats: RematriculaStats;
}>();
</script>

<template>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <StatWidget
            title="Pendentes de Análise"
            :value="stats.total_pendentes"
            description="Aguardando validação da equipe SEMED"
            :variant="stats.total_pendentes > 0 ? 'amber' : 'slate'"
        >
            <template #icon>
                <Clock class="h-5 w-5" />
            </template>
        </StatWidget>

        <StatWidget
            title="Homologadas / Concedidas"
            :value="stats.total_homologadas"
            description="Vagas alocadas e termos emitidos"
            variant="emerald"
        >
            <template #icon>
                <CheckCircle2 class="h-5 w-5" />
            </template>
        </StatWidget>

        <StatWidget
            title="Indeferidas / Recusadas"
            :value="stats.total_recusadas"
            description="Zoneamento incompatível ou pendência"
            :variant="stats.total_recusadas > 0 ? 'rose' : 'slate'"
        >
            <template #icon>
                <AlertCircle class="h-5 w-5" />
            </template>
        </StatWidget>

        <StatWidget
            title="Alunos / Irmãos Atendidos"
            :value="stats.total_alunos_atendidos"
            description="Estudantes transportados via portal"
            variant="indigo"
        >
            <template #icon>
                <Users class="h-5 w-5" />
            </template>
        </StatWidget>
    </div>
</template>
