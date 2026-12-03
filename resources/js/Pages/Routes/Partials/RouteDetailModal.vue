<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import BaseButton from '@/Components/BaseButton.vue';
import BaseModal from '@/Components/BaseModal.vue';
import { useFormatters } from '@/Composables/useFormatters';
import {
    AlertTriangle,
    Bus,
    Clock,
    GraduationCap,
    MapPin,
    User,
    Users,
} from 'lucide-vue-next';
import { ref, watch } from 'vue';

const props = defineProps<{
    show: boolean;
    routeId: number | null;
}>();

defineEmits<{
    (e: 'close'): void;
}>();

const { formatPlaca } = useFormatters();

const loading = ref(false);
const details = ref<any>(null);

const fetchDetails = async () => {
    if (!props.routeId) return;
    loading.value = true;
    try {
        const res = await fetch(route('linhas.show', props.routeId));
        if (res.ok) {
            details.value = await res.json();
        }
    } catch (e) {
        console.error('Erro ao buscar detalhes da rota:', e);
    } finally {
        loading.value = false;
    }
};

watch(
    () => props.routeId,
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
        if (open && props.routeId) {
            fetchDetails();
        }
    }
);
</script>

<template>
    <BaseModal
        :show="show"
        :title="details ? `Itinerário & Passageiros: ${details.linha.nome}` : 'Detalhes da Rota'"
        max-width="2xl"
        @close="$emit('close')"
    >
        <div v-if="loading" class="flex flex-col items-center justify-center py-12">
            <div class="h-8 w-8 animate-spin rounded-full border-4 border-indigo-600 border-t-transparent" />
            <p class="mt-3 text-sm text-slate-500">Carregando lista de passageiros...</p>
        </div>

        <div v-else-if="details" class="space-y-6">
            <!-- Header Resumo da Rota -->
            <div class="flex flex-col gap-4 rounded-md border border-slate-200/80 bg-slate-50 p-4 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800 dark:bg-slate-850">
                <div class="flex items-center gap-3">
                    <span class="inline-flex rounded-md bg-indigo-100 p-3 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-400">
                        <MapPin class="h-6 w-6" />
                    </span>
                    <div>
                        <h4 class="text-base font-bold text-slate-900 dark:text-white">
                            {{ details.linha.nome }}
                        </h4>
                        <div class="text-xs text-slate-500 dark:text-slate-400">
                            {{ details.linha.tipo_itinerario }}
                            <span v-if="details.linha.km_estimada"> • {{ details.linha.km_estimada }} KM</span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <BaseBadge :variant="details.is_lotada ? 'danger' : 'success'">
                        {{ details.is_lotada ? 'Capacidade Máxima' : `${details.capacidade - details.total_alunos} Vagas Disponíveis` }}
                    </BaseBadge>
                    <span class="rounded-md bg-slate-200 px-2 py-1 font-mono text-xs font-bold text-slate-700 dark:bg-slate-700 dark:text-slate-200">
                        {{ details.total_alunos }}/{{ details.capacidade }}
                    </span>
                </div>
            </div>

            <!-- Dados Operacionais (Veículo e Motorista) -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 text-xs">
                <div class="rounded-md border border-slate-200/80 bg-white p-3.5 dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center gap-2 font-semibold text-slate-700 dark:text-slate-300">
                        <Bus class="h-4 w-4 text-indigo-600 dark:text-indigo-400" />
                        Veículo Designado
                    </div>
                    <div v-if="details.linha.veiculo" class="mt-2 text-slate-600 dark:text-slate-400">
                        <div class="font-bold text-slate-900 dark:text-white">
                            {{ details.linha.veiculo.modelo }} ({{ formatPlaca(details.linha.veiculo.placa) }})
                        </div>
                        <div>Capacidade: {{ details.linha.veiculo.capacidade_passageiros }} passageiros</div>
                    </div>
                    <span v-else class="mt-2 block text-amber-600">Nenhum veículo vinculado</span>
                </div>

                <div class="rounded-md border border-slate-200/80 bg-white p-3.5 dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center gap-2 font-semibold text-slate-700 dark:text-slate-300">
                        <User class="h-4 w-4 text-indigo-600 dark:text-indigo-400" />
                        Motorista Titular
                    </div>
                    <div v-if="details.linha.motorista_titular" class="mt-2 text-slate-600 dark:text-slate-400">
                        <div class="font-bold text-slate-900 dark:text-white">
                            {{ details.linha.motorista_titular.nome }}
                        </div>
                        <div>CNH Cat: {{ details.linha.motorista_titular.categoria_cnh }}</div>
                    </div>
                    <span v-else class="mt-2 block text-amber-600">Nenhum motorista vinculado</span>
                </div>
            </div>

            <!-- Itinerário / Pontos de Parada -->
            <div v-if="details.linha.itinerario_fazendas_pontos" class="rounded-md border border-slate-200/80 bg-slate-50/70 p-3.5 text-xs dark:border-slate-800 dark:bg-slate-850">
                <span class="font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Itinerário de Fazendas & Paradas:</span>
                <p class="mt-1 text-slate-700 dark:text-slate-300">{{ details.linha.itinerario_fazendas_pontos }}</p>
            </div>

            <!-- Lista de Alunos Passageiros -->
            <div>
                <div class="mb-3 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <Users class="h-4 w-4 text-indigo-600 dark:text-indigo-400" />
                        <h5 class="text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                            Passageiros Ativos com Assento Garantido ({{ details.total_alunos }})
                        </h5>
                    </div>
                </div>

                <div v-if="details.linha.matriculas_transporte && details.linha.matriculas_transporte.length > 0" class="max-h-64 overflow-y-auto rounded-md border border-slate-200/80 dark:border-slate-800">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-slate-200 bg-slate-50 font-semibold text-slate-500 dark:border-slate-800 dark:bg-slate-800">
                            <tr>
                                <th class="p-2.5">Estudante</th>
                                <th class="p-2.5">Escola / Turno</th>
                                <th class="p-2.5">Ponto de Embarque</th>
                                <th class="p-2.5">Contato do Responsável</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <tr v-for="matricula in details.linha.matriculas_transporte" :key="matricula.id">
                                <td class="p-2.5 font-bold text-slate-900 dark:text-slate-100">
                                    {{ matricula.aluno?.nome }}
                                </td>
                                <td class="p-2.5 text-slate-600 dark:text-slate-400">
                                    {{ matricula.escola?.nome }} ({{ matricula.turno }})
                                </td>
                                <td class="p-2.5 text-slate-600 dark:text-slate-400">
                                    {{ matricula.ponto_embarque || 'Ponto Central' }}
                                </td>
                                <td class="p-2.5 text-slate-500">
                                    {{ matricula.aluno?.responsavel?.nome }} ({{ matricula.aluno?.responsavel?.telefone_principal }})
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else class="rounded border border-dashed border-slate-200 p-6 text-center text-xs text-slate-400 dark:border-slate-800">
                    Nenhum passageiro vinculado a esta rota no momento.
                </div>
            </div>

            <!-- Fila de Espera (RN-02) -->
            <div v-if="details.linha.filas_espera && details.linha.filas_espera.length > 0">
                <div class="mb-3 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <Clock class="h-4 w-4 text-amber-500" />
                        <h5 class="text-xs font-semibold uppercase tracking-wider text-amber-600 dark:text-amber-400">
                            Fila de Espera Oficial (RN-02) — {{ details.linha.filas_espera.length }} Alunos
                        </h5>
                    </div>
                </div>

                <div class="space-y-2">
                    <div
                        v-for="espera in details.linha.filas_espera"
                        :key="espera.id"
                        class="flex items-center justify-between rounded border border-amber-200 bg-amber-50/60 px-3 py-2 text-xs dark:border-amber-900/40 dark:bg-amber-950/20"
                    >
                        <div class="flex items-center gap-2">
                            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-amber-500 font-bold text-white text-[10px]">
                                #{{ espera.posicao }}
                            </span>
                            <span class="font-bold text-slate-800 dark:text-slate-200">{{ espera.aluno?.nome }}</span>
                            <span class="text-slate-500">({{ espera.escola?.nome }})</span>
                        </div>
                        <span class="text-slate-400">
                            Responsável: {{ espera.aluno?.responsavel?.telefone_principal }}
                        </span>
                    </div>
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
