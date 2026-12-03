<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import BaseButton from '@/Components/BaseButton.vue';
import BaseModal from '@/Components/BaseModal.vue';
import { useFormatters } from '@/Composables/useFormatters';
import type { Vehicle } from '@/types/vehicle';
import { AlertTriangle, Bus, CheckCircle2, Clock, MapPin, ShieldAlert, Wrench } from 'lucide-vue-next';
import { ref, watch } from 'vue';

const props = defineProps<{
    show: boolean;
    vehicleId: number | null;
}>();

defineEmits<{
    (e: 'close'): void;
}>();

const { formatCurrency, formatPlaca, formatKm, formatDate } = useFormatters();

const loading = ref(false);
const details = ref<any>(null);

const fetchDetails = async () => {
    if (!props.vehicleId) return;
    loading.value = true;
    try {
        const res = await fetch(route('veiculos.show', props.vehicleId));
        if (res.ok) {
            details.value = await res.json();
        }
    } catch (e) {
        console.error('Erro ao buscar detalhes do veículo:', e);
    } finally {
        loading.value = false;
    }
};

watch(
    () => props.vehicleId,
    (newId) => {
        if (newId && props.show) {
            fetchDetails();
        } else {
            details.value = null;
        }
    },
    { immediate: true }
);

watch(
    () => props.show,
    (open) => {
        if (open && props.vehicleId) {
            fetchDetails();
        }
    }
);
</script>

<template>
    <BaseModal
        :show="show"
        :title="details ? `Prontuário do Veículo: ${details.veiculo.placa}` : 'Prontuário do Veículo'"
        max-width="2xl"
        @close="$emit('close')"
    >
        <div v-if="loading" class="flex flex-col items-center justify-center py-12">
            <div class="h-8 w-8 animate-spin rounded-full border-4 border-indigo-600 border-t-transparent" />
            <p class="mt-3 text-sm text-slate-500">Carregando prontuário mecânico...</p>
        </div>

        <div v-else-if="details" class="space-y-6">
            <!-- Header Resumo -->
            <div class="flex flex-col gap-4 rounded-md border border-slate-200/80 bg-slate-50 p-4 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800 dark:bg-slate-850">
                <div class="flex items-center gap-3">
                    <div class="flex flex-col items-center justify-center rounded border border-slate-300 bg-white px-3 py-1.5 font-mono text-sm font-black tracking-wider text-slate-900 shadow-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <span class="text-[9px] font-semibold text-slate-400 uppercase">BRASIL</span>
                        {{ formatPlaca(details.veiculo.placa) }}
                    </div>
                    <div>
                        <h4 class="text-base font-bold text-slate-900 dark:text-white">
                            {{ details.veiculo.marca }} {{ details.veiculo.modelo }}
                        </h4>
                        <div class="text-xs text-slate-500 dark:text-slate-400">
                            Ano: {{ details.veiculo.ano_fabricacao }} • {{ details.veiculo.tipo }} • Capacidade: {{ details.veiculo.capacidade_passageiros }} pessoas • Tanque: <strong class="text-slate-700 dark:text-slate-300">{{ details.veiculo.capacidade_tanque || 0 }} L</strong>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <BaseBadge :variant="details.veiculo.status === 'OPERACIONAL' ? 'success' : 'warning'">
                        {{ details.veiculo.status }}
                    </BaseBadge>
                    <span v-if="details.veiculo.e_contas" class="rounded-md bg-slate-200 px-2 py-1 font-mono text-xs text-slate-700 dark:bg-slate-700 dark:text-slate-200">
                        Patr: {{ details.veiculo.e_contas }}
                    </span>
                </div>
            </div>

            <!-- Card Preventiva de Óleo & Odômetro -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="rounded-md border border-slate-200/80 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Odômetro Atual</span>
                        <Bus class="h-4 w-4 text-slate-400" />
                    </div>
                    <div class="mt-2 text-2xl font-bold font-mono text-slate-900 dark:text-white">
                        {{ formatKm(details.veiculo.km_atual) }}
                    </div>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Origem: {{ details.veiculo.frota === 'PROPRIA' ? 'Frota Própria Municipal' : 'Frota Terceirizada' }}</p>
                </div>

                <div
                    class="rounded-md border p-4"
                    :class="[
                        details.troca_pendente
                            ? 'border-rose-300 bg-rose-50/50 dark:border-rose-900/40 dark:bg-rose-950/20'
                            : 'border-emerald-300 bg-emerald-50/50 dark:border-emerald-900/40 dark:bg-emerald-950/20',
                    ]"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider" :class="details.troca_pendente ? 'text-rose-700 dark:text-rose-400' : 'text-emerald-700 dark:text-emerald-400'">
                            Preventiva de Lubrificação
                        </span>
                        <component
                            :is="details.troca_pendente ? AlertTriangle : CheckCircle2"
                            class="h-4 w-4"
                            :class="details.troca_pendente ? 'text-rose-600' : 'text-emerald-600'"
                        />
                    </div>
                    <div class="mt-2 text-lg font-bold font-mono" :class="details.troca_pendente ? 'text-rose-700 dark:text-rose-300' : 'text-emerald-700 dark:text-emerald-300'">
                        {{ details.troca_pendente ? 'TROCA DE ÓLEO VENCIDA' : 'Preventiva em Dia' }}
                    </div>
                    <div class="mt-1 text-xs text-slate-500">
                        <span v-if="details.km_restante_oleo !== null">
                            {{ details.km_restante_oleo <= 0 ? `Excedeu em ${Math.abs(details.km_restante_oleo)} km` : `Restam ${details.km_restante_oleo} km até a próxima troca` }}
                        </span>
                        <span v-else>Controle não inicializado</span>
                    </div>
                </div>
            </div>

            <!-- Linhas Associadas -->
            <div v-if="details.veiculo.linhas && details.veiculo.linhas.length > 0">
                <h5 class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    Rotas Escolares Vinculadas
                </h5>
                <div class="space-y-2">
                    <div
                        v-for="linha in details.veiculo.linhas"
                        :key="linha.id"
                        class="flex items-center justify-between rounded border border-slate-100 bg-slate-50/80 px-3 py-2 text-sm dark:border-slate-800 dark:bg-slate-800/40"
                    >
                        <div class="flex items-center gap-2">
                            <MapPin class="h-4 w-4 text-indigo-600 dark:text-indigo-400" />
                            <span class="font-medium text-slate-800 dark:text-slate-200">{{ linha.nome }}</span>
                            <BaseBadge variant="neutral">{{ linha.tipo_itinerario }}</BaseBadge>
                        </div>
                        <span v-if="linha.motorista_titular" class="text-xs text-slate-500">
                            Motorista: {{ linha.motorista_titular.nome }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Histórico de Ordens de Manutenção -->
            <div>
                <div class="mb-3 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <Wrench class="h-4 w-4 text-amber-500" />
                        <h5 class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Histórico de Manutenções Mecânicas
                        </h5>
                    </div>
                    <div class="text-xs font-medium text-slate-500">
                        Gasto Total: <span class="font-bold text-slate-900 dark:text-slate-100">{{ formatCurrency(details.total_gasto_manutencoes) }}</span>
                    </div>
                </div>

                <div v-if="details.veiculo.ordens_manutencao && details.veiculo.ordens_manutencao.length > 0" class="max-h-60 overflow-y-auto rounded border border-slate-200/80 dark:border-slate-800">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-slate-200 bg-slate-50 font-semibold text-slate-500 dark:border-slate-800 dark:bg-slate-800">
                            <tr>
                                <th class="p-2.5">Data</th>
                                <th class="p-2.5">Tipo</th>
                                <th class="p-2.5">Serviço / Oficina</th>
                                <th class="p-2.5 text-right">Valor</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <tr v-for="ordem in details.veiculo.ordens_manutencao" :key="ordem.id">
                                <td class="p-2.5 text-slate-500 font-mono">{{ formatDate(ordem.data_ordem) }}</td>
                                <td class="p-2.5">
                                    <BaseBadge :variant="ordem.tipo_manutencao === 'PREVENTIVA' ? 'info' : 'warning'">
                                        {{ ordem.tipo_manutencao }}
                                    </BaseBadge>
                                </td>
                                <td class="p-2.5">
                                    <div class="font-medium text-slate-800 dark:text-slate-200">{{ ordem.descricao_servico }}</div>
                                    <div class="text-[11px] text-slate-400">{{ ordem.oficina_prestador || 'Oficina SEMED' }}</div>
                                </td>
                                <td class="p-2.5 text-right font-semibold font-mono text-slate-900 dark:text-slate-100">
                                    {{ formatCurrency(ordem.valor_total) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else class="rounded border border-dashed border-slate-200 p-6 text-center text-xs text-slate-400 dark:border-slate-800">
                    Nenhuma ordem de manutenção registrada para este veículo.
                </div>
            </div>

            <!-- Footer -->
            <div class="flex justify-end border-t border-slate-100 pt-4 dark:border-slate-800">
                <BaseButton variant="outline" @click="$emit('close')">
                    Fechar
                </BaseButton>
            </div>
        </div>
    </BaseModal>
</template>
