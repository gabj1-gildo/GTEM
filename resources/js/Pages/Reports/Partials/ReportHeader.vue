<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import type { ReportTab } from '@/types/report';
import { FileSpreadsheet, FileText, Printer } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    activeTab: ReportTab;
    allowedTabs?: ReportTab[];
    exportParams?: Record<string, any>;
}>();

defineEmits<{
    (e: 'change-tab', tab: ReportTab): void;
}>();

const tabsAllowed = computed<ReportTab[]>(
    () => props.allowedTabs ?? ['sete', 'atendimento', 'manutencoes']
);

const isFleetOnly = computed(
    () => tabsAllowed.value.length === 1 && tabsAllowed.value[0] === 'manutencoes'
);

const print = () => {
    window.print();
};

const exportUrl = computed(() => {
    const cleanParams: Record<string, any> = { tipo: props.activeTab };
    if (props.exportParams) {
        Object.entries(props.exportParams).forEach(([key, val]) => {
            if (val !== null && val !== undefined && val !== '') {
                cleanParams[key] = val;
            }
        });
    }
    return route('relatorios.export-xlsx', cleanParams);
});
</script>

<template>
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex rounded bg-indigo-50 p-2 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-400">
                    <FileText class="h-6 w-6" />
                </span>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                    Relatórios e Exportação de Dados
                </h1>
            </div>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                {{
                    isFleetOnly
                        ? 'Demonstrativo consolidado de investimentos, peças, serviços mecânicos e ordens de manutenção da frota escolar.'
                        : 'Exportação padronizada de alunos para o SETE, atendimento por rotas e escolas e controle de custos de manutenção da frota.'
                }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 print:hidden">
            <BaseButton
                variant="outline"
                @click="print"
            >
                <Printer class="mr-2 h-4 w-4" />
                Imprimir
            </BaseButton>

            <a
                :href="exportUrl"
                class="inline-flex items-center justify-center rounded border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-xs hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
            >
                <FileSpreadsheet class="mr-2 h-4 w-4 text-emerald-600 dark:text-emerald-400" />
                Exportar XLSX
            </a>
        </div>
    </div>

    <!-- Abas de Navegação (3 Relatórios Oficiais) -->
    <div class="mt-4 flex flex-wrap border-b border-slate-200 print:hidden dark:border-slate-800">
        <button
            v-if="tabsAllowed.includes('sete')"
            type="button"
            class="border-b-2 px-5 py-2.5 text-sm font-medium transition-colors"
            :class="[
                activeTab === 'sete'
                    ? 'border-indigo-600 text-indigo-600 dark:border-indigo-400 dark:text-indigo-400'
                    : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-700 dark:text-slate-400'
            ]"
            @click="$emit('change-tab', 'sete')"
        >
            1. SETE (Exportação de Alunos)
        </button>

        <button
            v-if="tabsAllowed.includes('atendimento')"
            type="button"
            class="border-b-2 px-5 py-2.5 text-sm font-medium transition-colors"
            :class="[
                activeTab === 'atendimento'
                    ? 'border-indigo-600 text-indigo-600 dark:border-indigo-400 dark:text-indigo-400'
                    : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-700 dark:text-slate-400'
            ]"
            @click="$emit('change-tab', 'atendimento')"
        >
            2. Atendimento por Rotas e Escolas
        </button>

        <button
            v-if="tabsAllowed.includes('manutencoes')"
            type="button"
            class="border-b-2 px-5 py-2.5 text-sm font-medium transition-colors"
            :class="[
                activeTab === 'manutencoes'
                    ? 'border-indigo-600 text-indigo-600 dark:border-indigo-400 dark:text-indigo-400'
                    : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-700 dark:text-slate-400'
            ]"
            @click="$emit('change-tab', 'manutencoes')"
        >
            {{ isFleetOnly ? 'Custos e Manutenção da Frota' : '3. Custos e Manutenção da Frota' }}
        </button>
    </div>
</template>
