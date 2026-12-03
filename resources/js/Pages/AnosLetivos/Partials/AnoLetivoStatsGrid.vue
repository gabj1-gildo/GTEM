<script setup lang="ts">
import StatWidget from '@/Components/StatWidget.vue';
import type { AnoLetivoStats } from '@/types/ano-letivo';
import { Calendar, CheckCircle2, GraduationCap, Unlock } from 'lucide-vue-next';

defineProps<{
    stats: AnoLetivoStats;
}>();
</script>

<template>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <StatWidget
            title="Ano Letivo Ativo"
            :value="stats.ano_ativo"
            description="Vigência operacional padrão"
            variant="emerald"
        >
            <template #icon>
                <CheckCircle2 class="h-5 w-5" />
            </template>
        </StatWidget>

        <StatWidget
            title="Total de Ciclos"
            :value="stats.total_anos"
            description="Históricos e futuros"
            variant="indigo"
        >
            <template #icon>
                <Calendar class="h-5 w-5" />
            </template>
        </StatWidget>

        <StatWidget
            title="Rematrículas Abertas"
            :value="stats.rematriculas_abertas"
            description="Ciclos com portal liberado"
            variant="slate"
        >
            <template #icon>
                <Unlock class="h-5 w-5" />
            </template>
        </StatWidget>

        <StatWidget
            title="Matrículas no Ano Ativo"
            :value="stats.total_matriculas_ativo"
            description="Alunos com vaga garantida"
            variant="amber"
        >
            <template #icon>
                <GraduationCap class="h-5 w-5" />
            </template>
        </StatWidget>
    </div>
</template>
