<script setup lang="ts">
import StatWidget from '@/Components/StatWidget.vue';
import type { VehicleStats } from '@/types/vehicle';
import { AlertTriangle, Bus, CheckCircle2, Wrench } from 'lucide-vue-next';

defineProps<{
    stats: VehicleStats;
}>();
</script>

<template>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <StatWidget
            title="Total da Frota"
            :value="stats.total"
            description="Ônibus, vans, caminhões e utilitários"
            variant="indigo"
        >
            <template #icon>
                <Bus class="h-5 w-5" />
            </template>
        </StatWidget>

        <StatWidget
            title="Veículos Operacionais"
            :value="stats.operacionais"
            description="Aptos para transporte e circulação"
            variant="emerald"
        >
            <template #icon>
                <CheckCircle2 class="h-5 w-5" />
            </template>
        </StatWidget>

        <StatWidget
            title="Em Manutenção"
            :value="stats.manutencao"
            description="Na oficina para reparos ou vistorias"
            variant="amber"
        >
            <template #icon>
                <Wrench class="h-5 w-5" />
            </template>
        </StatWidget>

        <StatWidget
            title="Alerta de Troca de Óleo"
            :value="stats.alerta_oleo"
            description="Excederam o limite de KM preventiva"
            variant="rose"
        >
            <template #icon>
                <AlertTriangle class="h-5 w-5" />
            </template>
        </StatWidget>
    </div>
</template>
