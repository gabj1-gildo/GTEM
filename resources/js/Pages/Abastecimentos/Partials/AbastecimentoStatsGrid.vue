<script setup lang="ts">
import StatWidget from '@/Components/StatWidget.vue';
import { useFormatters } from '@/Composables/useFormatters';
import type { AbastecimentoStats } from '@/types/abastecimento';
import { CircleDollarSign, Droplets, Fuel, Gauge } from 'lucide-vue-next';

defineProps<{
    stats: AbastecimentoStats;
}>();

const { formatCurrency, formatNumber } = useFormatters();
</script>

<template>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <StatWidget
            title="Total Gasto com Combustível"
            :value="formatCurrency(stats.total_gasto)"
            :description="`${stats.periodo_rotulo} • ${stats.total_abastecimentos} registros`"
            variant="indigo"
        >
            <template #icon>
                <CircleDollarSign class="h-5 w-5" />
            </template>
        </StatWidget>

        <StatWidget
            title="Volume Total Abastecido"
            :value="`${formatNumber(stats.total_litros)} L`"
            description="Diesel, gasolina e arla"
            variant="blue"
        >
            <template #icon>
                <Droplets class="h-5 w-5" />
            </template>
        </StatWidget>

        <StatWidget
            title="Média da Frota"
            :value="stats.media_consumo_kml > 0 ? `${stats.media_consumo_kml} km/L` : '—'"
            description="Calculado entre tanques cheios"
            variant="emerald"
        >
            <template #icon>
                <Gauge class="h-5 w-5" />
            </template>
        </StatWidget>

        <StatWidget
            title="Maior Consumo no Período"
            :value="stats.veiculo_destaque ? stats.veiculo_destaque.placa : 'N/A'"
            :description="stats.veiculo_destaque ? `${stats.veiculo_destaque.modelo} (${formatCurrency(stats.veiculo_destaque.total_valor)})` : 'Nenhum registro recente'"
            variant="slate"
        >
            <template #icon>
                <Fuel class="h-5 w-5" />
            </template>
        </StatWidget>
    </div>
</template>
