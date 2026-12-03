<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import StatWidget from '@/Components/StatWidget.vue';
import { useFormatters } from '@/Composables/useFormatters';
import type { FundebData } from '@/types/report';
import { Bus, CircleDollarSign, GraduationCap, MapPin, School, Trees, Users } from 'lucide-vue-next';

defineProps<{
    data: FundebData;
}>();

const { formatCurrency } = useFormatters();
</script>

<template>
    <div class="space-y-6">
        <!-- KPIs Gerais do Censo Escolar -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <StatWidget
                title="Total Alunos Transportados"
                :value="data.kpis.total_alunos"
                description="Matrículas ativas no ano letivo de 2026"
                variant="indigo"
            >
                <template #icon>
                    <Users class="h-5 w-5" />
                </template>
            </StatWidget>

            <StatWidget
                title="Alunos da Zona Rural"
                :value="data.kpis.rural_count"
                :description="`${data.kpis.rural_percent}% do total atendido`"
                variant="emerald"
            >
                <template #icon>
                    <Trees class="h-5 w-5" />
                </template>
            </StatWidget>

            <StatWidget
                title="Extensão Diária Percorrida"
                :value="`${data.kpis.total_km_diario} KM`"
                description="Soma das 11 rotas municipais ativas"
                variant="slate"
            >
                <template #icon>
                    <MapPin class="h-5 w-5" />
                </template>
            </StatWidget>

            <StatWidget
                title="Custo Médio Per Capita"
                :value="formatCurrency(data.kpis.custo_per_capita)"
                description="Custo acumulado por aluno transportado"
                variant="amber"
            >
                <template #icon>
                    <CircleDollarSign class="h-5 w-5" />
                </template>
            </StatWidget>
        </div>

        <!-- Distribuição por Rede e Etapa -->
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <!-- Rede de Ensino -->
            <div class="rounded-md border border-slate-200/80 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center gap-2">
                    <School class="h-5 w-5 text-indigo-600 dark:text-indigo-400" />
                    <h3 class="font-bold text-slate-900 dark:text-slate-100">
                        Distribuição por Rede de Ensino
                    </h3>
                </div>
                <p class="mt-1 text-xs text-slate-500">
                    Critério para apuração de repasses complementares estado-município.
                </p>

                <div class="mt-4 space-y-3">
                    <div>
                        <div class="flex justify-between text-xs font-semibold text-slate-700 dark:text-slate-300">
                            <span>Rede Municipal (Prefeitura de Pirapora)</span>
                            <span>{{ data.kpis.municipal_count }} alunos ({{ data.kpis.total_alunos > 0 ? Math.round((data.kpis.municipal_count / data.kpis.total_alunos) * 100) : 0 }}%)</span>
                        </div>
                        <div class="mt-1 h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                            <div
                                class="h-full rounded-full bg-indigo-600"
                                :style="{ width: `${data.kpis.total_alunos > 0 ? (data.kpis.municipal_count / data.kpis.total_alunos) * 100 : 0}%` }"
                            />
                        </div>
                    </div>

                    <div>
                        <div class="flex justify-between text-xs font-semibold text-slate-700 dark:text-slate-300">
                            <span>Rede Estadual de Ensino (SEE/MG)</span>
                            <span>{{ data.kpis.estadual_count }} alunos ({{ data.kpis.total_alunos > 0 ? Math.round((data.kpis.estadual_count / data.kpis.total_alunos) * 100) : 0 }}%)</span>
                        </div>
                        <div class="mt-1 h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                            <div
                                class="h-full rounded-full bg-emerald-500"
                                :style="{ width: `${data.kpis.total_alunos > 0 ? (data.kpis.estadual_count / data.kpis.total_alunos) * 100 : 0}%` }"
                            />
                        </div>
                    </div>
                </div>
            </div>

            <!-- Etapa de Ensino -->
            <div class="rounded-md border border-slate-200/80 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center gap-2">
                    <GraduationCap class="h-5 w-5 text-indigo-600 dark:text-indigo-400" />
                    <h3 class="font-bold text-slate-900 dark:text-slate-100">
                        Distribuição por Etapa de Ensino
                    </h3>
                </div>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    Segmentação dos estudantes transportados por etapa e modalidade de ensino.
                </p>

                <div class="mt-4 grid grid-cols-3 gap-3">
                    <div class="rounded-md border border-slate-100 bg-slate-50 p-3 text-center dark:border-slate-800 dark:bg-slate-800/60">
                        <span class="text-xs font-medium text-slate-600 dark:text-slate-300">Ensino Fundamental</span>
                        <div class="mt-1 text-xl font-bold text-slate-900 dark:text-slate-100">
                            {{ data.kpis.fundamental_count }}
                        </div>
                    </div>

                    <div class="rounded-md border border-slate-100 bg-slate-50 p-3 text-center dark:border-slate-800 dark:bg-slate-800/60">
                        <span class="text-xs font-medium text-slate-600 dark:text-slate-300">Educação Infantil</span>
                        <div class="mt-1 text-xl font-bold text-slate-900 dark:text-slate-100">
                            {{ data.kpis.infantil_count }}
                        </div>
                    </div>

                    <div class="rounded-md border border-slate-100 bg-slate-50 p-3 text-center dark:border-slate-800 dark:bg-slate-800/60">
                        <span class="text-xs font-medium text-slate-600 dark:text-slate-300">Ensino Médio</span>
                        <div class="mt-1 text-xl font-bold text-slate-900 dark:text-slate-100">
                            {{ data.kpis.medio_count }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabela de Rotas / Linhas -->
        <div class="overflow-hidden rounded-md border border-slate-200/80 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-slate-200 px-6 py-4 dark:border-slate-800">
                <div class="flex items-center gap-2">
                    <Bus class="h-5 w-5 text-indigo-600" />
                    <h3 class="font-bold text-slate-900 dark:text-slate-100">
                        Quadro Demonstrativo por Linha / Rota Municipal
                    </h3>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600 dark:text-slate-300">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-300">
                        <tr>
                            <th class="px-6 py-3">Código & Linha</th>
                            <th class="px-6 py-3">Tipo</th>
                            <th class="px-6 py-3">Veículo Alocado</th>
                            <th class="px-6 py-3">Extensão (KM)</th>
                            <th class="px-6 py-3">Alunos Ativos</th>
                            <th class="px-6 py-3">Capacidade</th>
                            <th class="px-6 py-3 text-right">Ocupação</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <tr
                            v-for="l in data.linhas"
                            :key="l.id"
                            class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30"
                        >
                            <td class="px-6 py-3.5 font-semibold text-slate-900 dark:text-slate-100">
                                <span class="font-mono text-indigo-600 dark:text-indigo-400">{{ l.codigo }}</span> - {{ l.nome }}
                            </td>
                            <td class="px-6 py-3.5">
                                <BaseBadge :variant="l.tipo === 'RURAL' ? 'success' : 'neutral'">
                                    {{ l.tipo }}
                                </BaseBadge>
                            </td>
                            <td class="px-6 py-3.5 font-mono">
                                {{ l.veiculo_placa }}
                            </td>
                            <td class="px-6 py-3.5">
                                {{ l.km_estimada }} KM
                            </td>
                            <td class="px-6 py-3.5 font-bold">
                                {{ l.total_alunos }}
                            </td>
                            <td class="px-6 py-3.5 text-slate-500">
                                {{ l.capacidade }} lug.
                            </td>
                            <td class="px-6 py-3.5 text-right font-semibold" :class="l.taxa_ocupacao >= 100 ? 'text-rose-600' : 'text-slate-800 dark:text-slate-200'">
                                {{ l.taxa_ocupacao }}%
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tabela de Escolas Atendidas -->
        <div class="overflow-hidden rounded-md border border-slate-200/80 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-slate-200 px-6 py-4 dark:border-slate-800">
                <div class="flex items-center gap-2">
                    <School class="h-5 w-5 text-indigo-600" />
                    <h3 class="font-bold text-slate-900 dark:text-slate-100">
                        Atendimento por Escola Polo / Unidade Escolar
                    </h3>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600 dark:text-slate-300">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-300">
                        <tr>
                            <th class="px-6 py-3">Escola</th>
                            <th class="px-6 py-3">Rede de Ensino</th>
                            <th class="px-6 py-3">Polo / Região</th>
                            <th class="px-6 py-3 text-right">Alunos Atendidos</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <tr
                            v-for="e in data.escolas"
                            :key="e.id"
                            class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30"
                        >
                            <td class="px-6 py-3 font-semibold text-slate-900 dark:text-slate-100">
                                {{ e.nome }}
                            </td>
                            <td class="px-6 py-3">
                                <BaseBadge :variant="e.rede === 'MUNICIPAL' ? 'info' : 'neutral'">
                                    {{ e.rede }}
                                </BaseBadge>
                            </td>
                            <td class="px-6 py-3 text-slate-500">
                                {{ e.polo_regiao }}
                            </td>
                            <td class="px-6 py-3 text-right font-bold text-indigo-600 dark:text-indigo-400">
                                {{ e.total_alunos }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
