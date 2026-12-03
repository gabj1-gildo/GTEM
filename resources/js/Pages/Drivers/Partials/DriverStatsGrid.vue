<script setup lang="ts">
import StatWidget from '@/Components/StatWidget.vue';
import type { DriverStats } from '@/types/driver';
import { AlertTriangle, ShieldAlert, UserCheck, Users } from 'lucide-vue-next';

defineProps<{
    stats: DriverStats;
}>();
</script>

<template>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <StatWidget
            title="Motoristas Ativos"
            :value="stats.motoristas_ativos"
            :description="`${stats.total_motoristas} cadastrados na SEMED`"
            variant="indigo"
        >
            <template #icon>
                <Users class="h-5 w-5" />
            </template>
        </StatWidget>

        <StatWidget
            title="CNHs Críticas / Vencidas"
            :value="stats.cnh_vencidas + stats.cnh_criticas"
            :description="`${stats.cnh_vencidas} vencidas • ${stats.cnh_criticas} a vencer em 30d`"
            :variant="stats.cnh_vencidas + stats.cnh_criticas > 0 ? 'rose' : 'slate'"
        >
            <template #icon>
                <ShieldAlert class="h-5 w-5" />
            </template>
        </StatWidget>

        <StatWidget
            title="CNHs em Alerta (60 dias)"
            :value="stats.cnh_alerta"
            description="Exigem renovação médica/psicotécnica"
            :variant="stats.cnh_alerta > 0 ? 'amber' : 'slate'"
        >
            <template #icon>
                <AlertTriangle class="h-5 w-5" />
            </template>
        </StatWidget>

        <StatWidget
            title="Monitores Operacionais"
            :value="stats.total_monitores"
            :description="`${stats.linhas_sem_motorista} linhas sem motorista titular`"
            variant="emerald"
        >
            <template #icon>
                <UserCheck class="h-5 w-5" />
            </template>
        </StatWidget>
    </div>
</template>
