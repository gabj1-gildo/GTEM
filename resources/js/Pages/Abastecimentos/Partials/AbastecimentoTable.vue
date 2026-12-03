<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { useFormatters } from '@/Composables/useFormatters';
import type { AbastecimentoItem, AbastecimentoPagination } from '@/types/abastecimento';
import { Link, usePage } from '@inertiajs/vue3';
import { Edit2, Fuel, Gauge, Trash2 } from 'lucide-vue-next';
import { computed } from 'vue';

defineProps<{
    pagination: AbastecimentoPagination;
}>();

defineEmits<{
    (e: 'edit', item: AbastecimentoItem): void;
    (e: 'delete', item: AbastecimentoItem): void;
}>();

const { formatCurrency, formatDate, formatNumber } = useFormatters();
const page = usePage<any>();
const canManageAbastecimentos = computed(() => {
    const role = page.props.auth?.user?.role || 'atendente';
    return ['admin', 'gestor_frota', 'atendente'].includes(role);
});

const getFuelBadgeVariant = (fuel: string): 'success' | 'warning' | 'danger' | 'info' | 'neutral' => {
    switch (fuel) {
        case 'DIESEL_S10':
            return 'info';
        case 'DIESEL_S500':
            return 'neutral';
        case 'GASOLINA_COMUM':
        case 'GASOLINA_ADITIVADA':
            return 'danger';
        case 'ETANOL':
            return 'success';
        case 'ARLA_32':
            return 'warning';
        default:
            return 'neutral';
    }
};

const formatFuelLabel = (fuel: string) => {
    switch (fuel) {
        case 'DIESEL_S10':
            return 'Diesel S10';
        case 'DIESEL_S500':
            return 'Diesel S500';
        case 'GASOLINA_COMUM':
            return 'Gasolina Comum';
        case 'GASOLINA_ADITIVADA':
            return 'Gasolina Adit.';
        case 'ETANOL':
            return 'Etanol';
        case 'ARLA_32':
            return 'Arla 32';
        default:
            return fuel;
    }
};
</script>

<template>
    <div class="overflow-hidden rounded-lg border border-slate-200/80 bg-white shadow-2xs dark:border-slate-800 dark:bg-slate-900">
        <div v-if="pagination.data.length === 0" class="p-8">
            <EmptyState
                title="Nenhum abastecimento encontrado"
                description="Não há registros de abastecimento correspondentes aos filtros aplicados."
            >
                <template #icon>
                    <Fuel class="h-8 w-8 text-slate-400" />
                </template>
            </EmptyState>
        </div>

        <div v-else class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600 dark:text-slate-300">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:bg-slate-800/50 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3.5">Data / Hora</th>
                        <th class="px-4 py-3.5">Veículo</th>
                        <th class="px-4 py-3.5">Motorista</th>
                        <th class="px-4 py-3.5">Combustível</th>
                        <th class="px-4 py-3.5">Litros & Preço</th>
                        <th class="px-4 py-3.5">Valor Total</th>
                        <th class="px-4 py-3.5">Hodômetro & Consumo</th>
                        <th class="px-4 py-3.5">Posto / Cupom</th>
                        <th class="px-4 py-3.5 text-right">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                    <tr
                        v-for="item in pagination.data"
                        :key="item.id"
                        class="transition hover:bg-slate-50/70 dark:hover:bg-slate-800/40"
                    >
                        <!-- 1. Data e Hora -->
                        <td class="whitespace-nowrap px-4 py-3 font-medium text-slate-800 dark:text-slate-200">
                            <div>{{ formatDate(item.data_abastecimento) }}</div>
                            <div v-if="item.hora_abastecimento" class="text-xs text-slate-400">
                                {{ item.hora_abastecimento.substring(0, 5) }}
                            </div>
                        </td>

                        <!-- 2. Veículo -->
                        <td class="whitespace-nowrap px-4 py-3">
                            <div class="flex items-center gap-2">
                                <span class="rounded bg-slate-100 px-1.5 py-0.5 text-xs font-mono font-bold text-slate-800 dark:bg-slate-800 dark:text-slate-200">
                                    {{ item.veiculo?.placa || 'N/A' }}
                                </span>
                            </div>
                            <div class="text-xs text-slate-500 dark:text-slate-400">
                                {{ item.veiculo?.modelo }}
                            </div>
                        </td>

                        <!-- 3. Motorista -->
                        <td class="whitespace-nowrap px-4 py-3 text-xs">
                            <span v-if="item.motorista" class="text-slate-800 dark:text-slate-200 font-medium">
                                {{ item.motorista.nome }}
                            </span>
                            <span v-else class="text-slate-400 italic">Não informado</span>
                        </td>

                        <!-- 4. Combustível -->
                        <td class="whitespace-nowrap px-4 py-3">
                            <BaseBadge :variant="getFuelBadgeVariant(item.tipo_combustivel)">
                                {{ formatFuelLabel(item.tipo_combustivel) }}
                            </BaseBadge>
                            <span v-if="item.tanque_cheio" class="ml-1 text-[10px] text-emerald-600 dark:text-emerald-400 font-semibold">
                                (Cheio)
                            </span>
                        </td>

                        <!-- 5. Litros & Preço Unitário -->
                        <td class="whitespace-nowrap px-4 py-3 text-xs">
                            <div class="flex items-center gap-1.5 font-bold text-slate-900 dark:text-slate-100">
                                <span>{{ formatNumber(item.quantidade_litros) }} L</span>
                                <span
                                    v-if="item.veiculo?.capacidade_tanque && item.quantidade_litros > (item.veiculo.capacidade_tanque * 1.05)"
                                    class="rounded bg-rose-100 px-1 py-0.5 text-[9px] font-extrabold text-rose-700 dark:bg-rose-900/60 dark:text-rose-200"
                                    :title="`Volume excede a capacidade física do tanque (${item.veiculo.capacidade_tanque} L)`"
                                >
                                    ⚠️ > Tanque
                                </span>
                            </div>
                            <div class="text-[11px] text-slate-400">
                                R$ {{ Number(item.valor_unitario).toFixed(3) }}/L
                                <span v-if="item.veiculo?.capacidade_tanque" class="text-slate-400">
                                    • Tanq: {{ item.veiculo.capacidade_tanque }}L
                                </span>
                            </div>
                        </td>

                        <!-- 6. Valor Total -->
                        <td class="whitespace-nowrap px-4 py-3">
                            <span class="text-xs font-bold text-emerald-600 dark:text-emerald-400">
                                {{ formatCurrency(item.valor_total) }}
                            </span>
                        </td>

                        <!-- 7. Hodômetro & Consumo -->
                        <td class="whitespace-nowrap px-4 py-3 text-xs">
                            <div class="flex items-center gap-1 font-mono text-slate-700 dark:text-slate-300">
                                <Gauge class="h-3.5 w-3.5 text-slate-400" />
                                <span>{{ formatNumber(item.hodometro_km) }} KM</span>
                            </div>
                            <div v-if="item.consumo_medio_kml" class="mt-0.5 text-[11px] text-indigo-600 dark:text-indigo-400 font-semibold">
                                Média: {{ item.consumo_medio_kml }} km/L
                                <span v-if="item.km_rodados" class="text-slate-400 font-normal">
                                    (+{{ item.km_rodados }} km)
                                </span>
                            </div>
                        </td>

                        <!-- 8. Posto & Cupom / Req -->
                        <td class="px-4 py-3 text-xs max-w-[180px] truncate">
                            <div class="font-medium text-slate-800 dark:text-slate-200 truncate" :title="item.posto_combustivel">
                                {{ item.posto_combustivel }}
                            </div>
                            <div class="text-[11px] text-slate-400 truncate">
                                <span v-if="item.numero_requisicao">Req: {{ item.numero_requisicao }}</span>
                                <span v-if="item.cupom_fiscal"> • NF: {{ item.cupom_fiscal }}</span>
                            </div>
                        </td>

                        <!-- 9. Ações -->
                        <td class="whitespace-nowrap px-4 py-3 text-right">
                            <div v-if="canManageAbastecimentos" class="inline-flex items-center gap-1.5">
                                <button
                                    type="button"
                                    class="rounded p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800 dark:hover:text-slate-300"
                                    title="Editar registro"
                                    @click="$emit('edit', item)"
                                >
                                    <Edit2 class="h-4 w-4" />
                                </button>
                                <button
                                    type="button"
                                    class="rounded p-1.5 text-rose-400 hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/40"
                                    title="Remover abastecimento"
                                    @click="$emit('delete', item)"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </button>
                            </div>
                            <span v-else class="text-[11px] font-medium text-slate-400">
                                Somente leitura
                            </span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Paginação -->
        <div
            v-if="pagination.links.length > 3"
            class="flex items-center justify-between border-t border-slate-100 px-4 py-3 dark:border-slate-800/60 sm:px-6"
        >
            <div class="text-xs text-slate-500">
                Mostrando <strong>{{ pagination.data.length }}</strong> de <strong>{{ pagination.total }}</strong> registros
            </div>
            <div class="flex items-center gap-1">
                <Link
                    v-for="(link, i) in pagination.links"
                    :key="i"
                    :href="link.url || '#'"
                    :class="[
                        'rounded px-2.5 py-1 text-xs font-medium transition',
                        link.active
                            ? 'bg-blue-600 text-white'
                            : link.url
                            ? 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'
                            : 'cursor-not-allowed text-slate-300 dark:text-slate-600',
                    ]"
                    v-html="link.label"
                />
            </div>
        </div>
    </div>
</template>
