<script setup lang="ts">
import StatWidget from '@/Components/StatWidget.vue';
import type { StudentStats } from '@/types/student';
import { usePage } from '@inertiajs/vue3';
import { Clock, GraduationCap, HeartHandshake, UserCheck } from 'lucide-vue-next';
import { computed } from 'vue';

defineProps<{
    stats: StudentStats;
}>();

const page = usePage<any>();
const canManageStudents = computed(() => {
    const role = page.props.auth?.user?.role || 'atendente';
    return ['admin', 'atendente'].includes(role);
});
</script>

<template>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <StatWidget
            :title="canManageStudents ? 'Total de Estudantes' : 'Passageiros Vinculados'"
            :value="stats.total"
            :description="canManageStudents ? 'Cadastrados no banco SEMED' : 'Alunos alocados nas suas rotas'"
            variant="indigo"
        >
            <template #icon>
                <GraduationCap class="h-5 w-5" />
            </template>
        </StatWidget>

        <StatWidget
            title="Matrículas Ativas"
            :value="stats.ativos"
            :description="stats.ano_letivo ? `Ativas no Ano Letivo ${stats.ano_letivo}` : 'Com vaga garantida nas rotas'"
            variant="emerald"
        >
            <template #icon>
                <UserCheck class="h-5 w-5" />
            </template>
        </StatWidget>

        <StatWidget
            title="Fila de Espera"
            :value="stats.fila_espera"
            :description="stats.ano_letivo ? `Em espera no Ano Letivo ${stats.ano_letivo}` : 'Aguardando liberação de assento'"
            variant="amber"
        >
            <template #icon>
                <Clock class="h-5 w-5" />
            </template>
        </StatWidget>

        <StatWidget
            title="Educação Especial / PCD"
            :value="stats.pcd"
            description="Atendimento com acessibilidade"
            variant="rose"
        >
            <template #icon>
                <HeartHandshake class="h-5 w-5" />
            </template>
        </StatWidget>
    </div>
</template>
