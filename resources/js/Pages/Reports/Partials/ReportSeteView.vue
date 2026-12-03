<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import BaseButton from '@/Components/BaseButton.vue';
import BaseInput from '@/Components/BaseInput.vue';
import BaseSelect from '@/Components/BaseSelect.vue';
import EmptyState from '@/Components/EmptyState.vue';
import StatWidget from '@/Components/StatWidget.vue';
import type { SeteData } from '@/types/report';
import { router } from '@inertiajs/vue3';
import {
    FileSpreadsheet,
    Filter,
    GraduationCap,
    MapPin,
    RotateCcw,
    Trees,
    Users,
} from 'lucide-vue-next';
import { computed, reactive } from 'vue';

const props = defineProps<{
    data: SeteData;
}>();

const form = reactive({
    ano_letivo: String(props.data.filters.ano_letivo || props.data.ano_letivo || 2026),
    escola_id: props.data.filters.escola_id ? String(props.data.filters.escola_id) : '',
    linha_id: props.data.filters.linha_id ? String(props.data.filters.linha_id) : '',
    turno: props.data.filters.turno || '',
    localizacao: props.data.filters.localizacao || '',
    search: props.data.filters.search || '',
});

const anoOptions = computed(() =>
    props.data.options.anos_letivos.map((a) => ({
        label: `Ano Letivo ${a.ano}${a.ativo ? ' (Ativo)' : ''}`,
        value: String(a.ano),
    }))
);

const escolaOptions = computed(() => [
    { label: 'Todas as Escolas', value: '' },
    ...props.data.options.escolas.map((e) => ({
        label: `${e.nome} (${e.rede})`,
        value: String(e.id),
    })),
]);

const linhaOptions = computed(() => [
    { label: 'Todas as Linhas', value: '' },
    ...props.data.options.linhas.map((l) => ({
        label: l.tipo_itinerario ? `${l.nome} (${l.tipo_itinerario})` : l.nome,
        value: String(l.id),
    })),
]);

const turnoOptions = [
    { label: 'Todos os Turnos', value: '' },
    { label: 'Manhã', value: 'MANHA' },
    { label: 'Tarde', value: 'TARDE' },
    { label: 'Noite', value: 'NOITE' },
    { label: 'Integral', value: 'INTEGRAL' },
];

const localizacaoOptions = [
    { label: 'Todas (Rural & Urbana)', value: '' },
    { label: 'Rural', value: 'RURAL' },
    { label: 'Urbana', value: 'URBANA' },
];

const apply = () => {
    router.get(
        route('relatorios.index'),
        { tab: 'sete', ...form } as any,
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        }
    );
};

const reset = () => {
    form.escola_id = '';
    form.linha_id = '';
    form.turno = '';
    form.localizacao = '';
    form.search = '';
    apply();
};

const isFiltered = computed(
    () => !!(form.escola_id || form.linha_id || form.turno || form.localizacao || form.search)
);

const csvUrl = computed(() =>
    route('relatorios.export-xlsx', {
        tipo: 'sete',
        ano_letivo: form.ano_letivo,
        escola_id: form.escola_id || undefined,
        linha_id: form.linha_id || undefined,
        turno: form.turno || undefined,
        localizacao: form.localizacao || undefined,
        search: form.search || undefined,
    })
);
</script>

<template>
    <div class="space-y-6">
        <!-- Barra de Filtros SETE -->
        <div class="rounded-md border border-slate-200/80 bg-white p-4 shadow-sm print:hidden dark:border-slate-800 dark:bg-slate-900">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
                <div>
                    <BaseSelect
                        v-model="form.ano_letivo"
                        label="Ano Letivo"
                        :options="anoOptions"
                        @change="apply"
                    />
                </div>

                <div class="lg:col-span-2">
                    <BaseSelect
                        v-model="form.escola_id"
                        label="Escola"
                        :options="escolaOptions"
                        @change="apply"
                    />
                </div>

                <div>
                    <BaseSelect
                        v-model="form.linha_id"
                        label="Linha de Transporte"
                        :options="linhaOptions"
                        @change="apply"
                    />
                </div>

                <div>
                    <BaseSelect
                        v-model="form.turno"
                        label="Turno"
                        :options="turnoOptions"
                        @change="apply"
                    />
                </div>

                <div>
                    <BaseSelect
                        v-model="form.localizacao"
                        label="Localização"
                        :options="localizacaoOptions"
                        @change="apply"
                    />
                </div>
            </div>

            <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div class="w-full sm:max-w-md">
                    <BaseInput
                        v-model="form.search"
                        label="Buscar Aluno ou Responsável"
                        placeholder="Digite o nome do estudante ou responsável..."
                        @keyup.enter="apply"
                    />
                </div>

                <div class="flex items-center gap-2">
                    <BaseButton
                        variant="primary"
                        size="sm"
                        @click="apply"
                    >
                        <Filter class="mr-1.5 h-3.5 w-3.5" />
                        Aplicar Filtros
                    </BaseButton>

                    <BaseButton
                        v-if="isFiltered"
                        variant="outline"
                        size="sm"
                        title="Limpar Filtros"
                        @click="reset"
                    >
                        <RotateCcw class="mr-1.5 h-3.5 w-3.5" />
                        Limpar
                    </BaseButton>
                </div>
            </div>
        </div>

        <!-- KPIs Resumo SETE -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <StatWidget
                title="Alunos no Relatório SETE"
                :value="data.kpis.total_alunos"
                :description="`Matrículas ativas em ${data.ano_letivo}`"
                variant="indigo"
            >
                <template #icon>
                    <Users class="h-5 w-5" />
                </template>
            </StatWidget>

            <StatWidget
                title="Localização Rural"
                :value="data.kpis.rural_count"
                :description="`${data.kpis.urbana_count} aluno(s) em localização urbana`"
                variant="emerald"
            >
                <template #icon>
                    <Trees class="h-5 w-5" />
                </template>
            </StatWidget>

            <StatWidget
                title="Nível Fundamental"
                :value="data.kpis.fundamental_count"
                description="Estudantes do Ensino Fundamental"
                variant="slate"
            >
                <template #icon>
                    <GraduationCap class="h-5 w-5" />
                </template>
            </StatWidget>

            <StatWidget
                title="Nível Médio / Outros"
                :value="data.kpis.medio_count + data.kpis.outro_nivel_count"
                :description="`${data.kpis.medio_count} Médio • ${data.kpis.outro_nivel_count} Infantil/Outro`"
                variant="amber"
            >
                <template #icon>
                    <MapPin class="h-5 w-5" />
                </template>
            </StatWidget>
        </div>

        <!-- Tabela Oficial com as 10 Colunas do SETE -->
        <div class="overflow-hidden rounded-md border border-slate-200/80 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex flex-col gap-3 border-b border-slate-200 px-6 py-4 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800">
                <div>
                    <h3 class="font-bold text-slate-900 dark:text-slate-100">
                        Listagem Oficial de Estudantes — Padrão SETE ({{ data.registros.length }} registros)
                    </h3>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Colunas padronizadas: Nome do Aluno, Data de Nascimento, Sexo, Cor, Nome Responsável, Grau de Parentesco, Endereço Aluno, Localização do Aluno, Nível e Turno.
                    </p>
                </div>

                <a
                    :href="csvUrl"
                    class="inline-flex items-center justify-center rounded border border-emerald-600 bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-emerald-700 print:hidden"
                >
                    <FileSpreadsheet class="mr-1.5 h-4 w-4" />
                    Exportar Planilha SETE (.XLSX)
                </a>
            </div>

            <div v-if="data.registros.length > 0" class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600 dark:text-slate-300">
                    <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-300">
                        <tr>
                            <th class="px-2.5 py-3">Nome do Aluno</th>
                            <th class="px-2.5 py-3 whitespace-nowrap">Data de Nascimento</th>
                            <th class="px-2.5 py-3">Sexo</th>
                            <th class="px-2.5 py-3">Cor</th>
                            <th class="px-2.5 py-3">Nome Responsável</th>
                            <th class="px-2.5 py-3">Grau de Parentesco</th>
                            <th class="px-2.5 py-3">Endereço Aluno</th>
                            <th class="px-2.5 py-3">Localização do Aluno</th>
                            <th class="px-2.5 py-3">Nível</th>
                            <th class="px-2.5 py-3">Turno</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <tr
                            v-for="r in data.registros"
                            :key="r.id"
                            class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30"
                        >
                            <td class="px-2.5 py-3 font-semibold text-slate-900 dark:text-slate-100">
                                {{ r.nome_aluno }}
                            </td>
                            <td class="px-2.5 py-3 font-mono whitespace-nowrap">
                                {{ r.data_nascimento }}
                            </td>
                            <td class="px-2.5 py-3 whitespace-nowrap">
                                {{ r.sexo }}
                            </td>
                            <td class="px-2.5 py-3 whitespace-nowrap">
                                {{ r.cor }}
                            </td>
                            <td class="px-2.5 py-3 font-medium text-slate-800 dark:text-slate-200">
                                {{ r.nome_responsavel }}
                            </td>
                            <td class="px-2.5 py-3 whitespace-nowrap">
                                <span class="inline-flex rounded bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    {{ r.grau_parentesco }}
                                </span>
                            </td>
                            <td class="px-2.5 py-3 max-w-[190px] truncate" :title="r.endereco_aluno">
                                {{ r.endereco_aluno }}
                            </td>
                            <td class="px-2.5 py-3 whitespace-nowrap">
                                <BaseBadge :variant="r.localizacao_aluno === 'Rural' ? 'success' : 'info'">
                                    {{ r.localizacao_aluno }}
                                </BaseBadge>
                            </td>
                            <td class="px-2.5 py-3 whitespace-nowrap font-medium">
                                {{ r.nivel }}
                            </td>
                            <td class="px-2.5 py-3 whitespace-nowrap">
                                <BaseBadge variant="neutral">
                                    {{ r.turno }}
                                </BaseBadge>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <EmptyState
                v-else
                title="Nenhum estudante encontrado para os filtros selecionados"
                description="Altere os filtros de Ano Letivo, Escola, Linha ou Localização para listar os dados do relatório SETE."
            />
        </div>
    </div>
</template>
