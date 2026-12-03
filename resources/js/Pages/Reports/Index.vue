<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type { FundebData, ReportTab, SeteData, TceData } from '@/types/report';
import { Head, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

import ReportFundebView from './Partials/ReportFundebView.vue';
import ReportHeader from './Partials/ReportHeader.vue';
import ReportPrintView from './Partials/ReportPrintView.vue';
import ReportSeteView from './Partials/ReportSeteView.vue';
import ReportTceView from './Partials/ReportTceView.vue';

const props = defineProps<{
    sete: SeteData | null;
    atendimento: FundebData | null;
    manutencoes: TceData;
    activeTab: ReportTab;
    allowedTabs?: ReportTab[];
}>();

const availableTabs = computed<ReportTab[]>(
    () => props.allowedTabs ?? ['sete', 'atendimento', 'manutencoes']
);

const currentTab = ref<ReportTab>(
    props.activeTab || (props.sete ? 'sete' : 'manutencoes')
);

watch(
    () => props.activeTab,
    (newTab) => {
        if (newTab && availableTabs.value.includes(newTab)) {
            currentTab.value = newTab;
        }
    }
);

const exportParams = computed(() => {
    if (currentTab.value === 'sete' && props.sete) {
        return props.sete.filters;
    }
    if (currentTab.value === 'atendimento' && props.atendimento) {
        return { ano_letivo: props.atendimento.ano_letivo };
    }
    return props.manutencoes.filters;
});

const switchTab = (tab: ReportTab) => {
    if (!availableTabs.value.includes(tab)) {
        return;
    }
    currentTab.value = tab;
    router.get(
        route('relatorios.index'),
        { tab } as any,
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        }
    );
};
</script>

<template>
    <Head title="Relatórios e Exportação de Dados" />

    <AuthenticatedLayout>
        <template #header>
            <ReportHeader
                :active-tab="currentTab"
                :allowed-tabs="availableTabs"
                :export-params="exportParams"
                @change-tab="switchTab"
            />
        </template>

        <!-- Visualização Interativa em Tela (Oculta na Impressão) -->
        <div class="space-y-6 py-6 print:hidden">
            <ReportSeteView
                v-if="currentTab === 'sete' && sete"
                :data="sete"
            />

            <ReportFundebView
                v-else-if="currentTab === 'atendimento' && atendimento"
                :data="atendimento"
            />

            <ReportTceView
                v-else-if="currentTab === 'manutencoes'"
                :data="manutencoes"
            />
        </div>

        <!-- Documento Oficial Formatado Exclusivo para Impressão (A4 Paisagem) -->
        <ReportPrintView
            :active-tab="currentTab"
            :sete="sete"
            :atendimento="atendimento"
            :manutencoes="manutencoes"
        />
    </AuthenticatedLayout>
</template>
