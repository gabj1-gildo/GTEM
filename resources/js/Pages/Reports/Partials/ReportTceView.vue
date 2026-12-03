<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import BaseButton from '@/Components/BaseButton.vue';
import BaseInput from '@/Components/BaseInput.vue';
import BaseSelect from '@/Components/BaseSelect.vue';
import StatWidget from '@/Components/StatWidget.vue';
import { useFormatters } from '@/Composables/useFormatters';
import type { TceData } from '@/types/report';
import { router } from '@inertiajs/vue3';
import { CircleDollarSign, Filter, RotateCcw, Wrench } from 'lucide-vue-next';
import { computed, reactive } from 'vue';

const props = defineProps<{
    data: TceData;
}>();

const { formatCurrency, formatDate } = useFormatters();

const form = reactive({
    data_inicio: props.data.filters.data_inicio || '',
    data_fim: props.data.filters.data_fim || '',
    veiculo_id: props.data.filters.veiculo_id || '',
});

const veiculoOptions = computed(() => [
    { label: 'Todos os Veículos', value: '' },
    ...props.data.veiculos.map((v) => ({
        label: `${v.placa} - ${v.modelo}${v.e_contas ? ` (Patr. ${v.e_contas})` : ''}`,
        value: String(v.id),
    })),
]);

const apply = () => {
    router.get(
        route('relatorios.index'),
        { tab: 'manutencoes', ...form } as any,
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        }
    );
};

const reset = () => {
    form.data_inicio = '';
    form.data_fim = '';
    form.veiculo_id = '';
    apply();
};

const isFiltered = computed(() => !!(form.data_inicio || form.data_fim || form.veiculo_id));
</script>

<template>
    <div class="space-y-6">
        <!-- Filtros do TCE -->
        <div class="rounded-md border border-slate-200/80 bg-white p-4 shadow-sm print:hidden dark:border-slate-800 dark:bg-slate-900">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <BaseInput
                        v-model="form.data_inicio"
                        type="date"
                        label="Período De"
                        @change="apply"
                    />
                </div>

                <div>
                    <BaseInput
                        v-model="form.data_fim"
                        type="date"
                        label="Até"
                        @change="apply"
                    />
                </div>

                <div>
                    <BaseSelect
                        v-model="form.veiculo_id"
                        label="Veículo / Patrimônio"
                        :options="veiculoOptions"
                        @change="apply"
                    />
                </div>

                <div class="flex items-end gap-2">
                    <BaseButton
                        variant="primary"
                        class="w-full text-xs"
                        @click="apply"
                    >
                        <Filter class="mr-1.5 h-3.5 w-3.5" />
                        Filtrar Período
                    </BaseButton>

                    <BaseButton
                        v-if="isFiltered"
                        variant="outline"
                        title="Limpar Filtros"
                        @click="reset"
                    >
                        <RotateCcw class="h-4 w-4" />
                    </BaseButton>
                </div>
            </div>
        </div>

        <!-- KPIs Gerais de Prestação de Contas -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <StatWidget
                title="Total Geral Investido"
                :value="formatCurrency(data.kpis.total_investido)"
                description="Auditoria do período selecionado"
                variant="indigo"
            >
                <template #icon>
                    <CircleDollarSign class="h-5 w-5" />
                </template>
            </StatWidget>

            <StatWidget
                title="Despesas com Peças"
                :value="formatCurrency(data.kpis.total_pecas)"
                description="Peças, filtros, óleos e pneus"
                variant="emerald"
            >
                <template #icon>
                    <Wrench class="h-5 w-5" />
                </template>
            </StatWidget>

            <StatWidget
                title="Serviços Mecânicos"
                :value="formatCurrency(data.kpis.total_servicos)"
                description="Mão de obra especializada terceirizada"
                variant="amber"
            >
                <template #icon>
                    <Wrench class="h-5 w-5" />
                </template>
            </StatWidget>

            <StatWidget
                title="Ordens Executadas"
                :value="data.kpis.total_ordens"
                :description="`${data.kpis.total_preventivas} preventivas • ${data.kpis.total_corretivas} corretivas`"
                variant="slate"
            >
                <template #icon>
                    <Wrench class="h-5 w-5" />
                </template>
            </StatWidget>
        </div>

        <!-- Tabela por Veículo / Patrimônio Municipal -->
        <div class="overflow-hidden rounded-md border border-slate-200/80 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-slate-200 px-6 py-4 dark:border-slate-800">
                <h3 class="font-bold text-slate-900 dark:text-slate-100">
                    Demonstrativo de Custos por Veículo da Frota
                </h3>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                    Discriminação de despesas com peças e serviços mecânicos por veículo escolar de Pirapora/MG.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600 dark:text-slate-300">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-300">
                        <tr>
                            <th class="px-6 py-3">Patrimônio E-Contas</th>
                            <th class="px-6 py-3">Placa / Modelo</th>
                            <th class="px-6 py-3 text-center">Total O.S.</th>
                            <th class="px-6 py-3 text-right">Peças (R$)</th>
                            <th class="px-6 py-3 text-right">Serviços (R$)</th>
                            <th class="px-6 py-3 text-right">Valor Total (R$)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <tr
                            v-for="v in data.por_veiculo"
                            :key="v.veiculo_id"
                            class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30"
                        >
                            <td class="px-6 py-3 font-mono font-bold text-indigo-600 dark:text-indigo-400">
                                {{ v.e_contas }}
                            </td>
                            <td class="px-6 py-3 font-semibold text-slate-900 dark:text-slate-100">
                                <span class="font-mono">{{ v.placa }}</span> - {{ v.modelo }} ({{ v.ano }})
                            </td>
                            <td class="px-6 py-3 text-center">
                                <span class="inline-flex rounded-md bg-slate-100 px-2 py-0.5 text-xs font-semibold dark:bg-slate-800">
                                    {{ v.total_ordens }} ({{ v.total_preventivas }} prev. / {{ v.total_corretivas }} corr.)
                                </span>
                            </td>
                            <td class="px-6 py-3 text-right">
                                {{ formatCurrency(v.valor_pecas) }}
                            </td>
                            <td class="px-6 py-3 text-right">
                                {{ formatCurrency(v.valor_servicos) }}
                            </td>
                            <td class="px-6 py-3 text-right font-bold text-slate-900 dark:text-slate-100">
                                {{ formatCurrency(v.valor_total) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tabela Analítica de Ordens de Serviço Recentes -->
        <div class="overflow-hidden rounded-md border border-slate-200/80 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-slate-200 px-6 py-4 dark:border-slate-800">
                <h3 class="font-bold text-slate-900 dark:text-slate-100">
                    Amostragem de Ordens de Serviço do Período
                </h3>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600 dark:text-slate-300">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-300">
                        <tr>
                            <th class="px-6 py-3">O.S. / Data</th>
                            <th class="px-6 py-3">Veículo</th>
                            <th class="px-6 py-3">Fornecedor Terceirizado</th>
                            <th class="px-6 py-3">Serviço Executado</th>
                            <th class="px-6 py-3">Tipo</th>
                            <th class="px-6 py-3 text-right">Valor Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <tr
                            v-for="o in data.ordens_recentes"
                            :key="o.id"
                            class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30"
                        >
                            <td class="px-6 py-3">
                                <span class="font-mono text-xs font-bold text-slate-900 dark:text-slate-100">{{ o.numero_ordem }}</span>
                                <div class="text-[11px] text-slate-400">{{ formatDate(o.data_servico) }}</div>
                            </td>
                            <td class="px-6 py-3 font-mono font-semibold">
                                {{ o.placa }}
                            </td>
                            <td class="px-6 py-3 font-medium">
                                {{ o.fornecedor }}
                            </td>
                            <td class="px-6 py-3 text-xs">
                                {{ o.servico }}
                            </td>
                            <td class="px-6 py-3">
                                <BaseBadge :variant="o.tipo === 'PREVENTIVA' ? 'success' : 'warning'">
                                    {{ o.tipo }}
                                </BaseBadge>
                            </td>
                            <td class="px-6 py-3 text-right font-bold text-slate-900 dark:text-slate-100">
                                {{ formatCurrency(o.valor_total) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
