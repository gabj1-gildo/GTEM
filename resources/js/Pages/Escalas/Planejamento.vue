<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type {
    DayInfo,
    EscalaSlot,
    LineGridRow,
    PlanningFilters,
    PlanningOptions,
    PlanningPeriod,
    PlanningStats,
} from '@/types/planejamento-escala';
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

import PlanningCalendarGrid from './Partials/PlanningCalendarGrid.vue';
import PlanningFilterBar from './Partials/PlanningFilterBar.vue';
import PlanningGenerateModal from './Partials/PlanningGenerateModal.vue';
import PlanningHeader from './Partials/PlanningHeader.vue';
import PlanningStatsGrid from './Partials/PlanningStatsGrid.vue';
import PlanningSubstituteModal from './Partials/PlanningSubstituteModal.vue';

const props = defineProps<{
    grade: LineGridRow[];
    dias_do_mes: DayInfo[];
    periodo: PlanningPeriod;
    filters: PlanningFilters;
    stats: PlanningStats;
    options: PlanningOptions;
}>();

const page = usePage<any>();
const canManagePlanning = computed(() => {
    const role = page.props.auth?.user?.role || 'atendente';
    return ['admin', 'atendente'].includes(role);
});

const currentFilters = ref<PlanningFilters>({ ...props.filters });

const applyFilters = () => {
    router.get(route('planejamento-escalas.index'), currentFilters.value as any, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const resetFilters = () => {
    const now = new Date();
    currentFilters.value = {
        mes: now.getMonth() + 1,
        ano: now.getFullYear(),
        linha_id: '',
    };
    applyFilters();
};

// Modais
const isGenerateModalOpen = ref(false);
const isSubstituteModalOpen = ref(false);
const isPeriodSubstituteMode = ref(false);
const selectedSlotData = ref<{ slot: EscalaSlot | null; linha: LineGridRow; dia: DayInfo } | null>(null);

const handleCellClick = (payload: { slot: EscalaSlot; linha: LineGridRow; dia: DayInfo }) => {
    if (!canManagePlanning.value) return;
    selectedSlotData.value = payload;
    isPeriodSubstituteMode.value = false;
    isSubstituteModalOpen.value = true;
};

const openSubstitutePeriod = () => {
    if (!canManagePlanning.value) return;
    selectedSlotData.value = null;
    isPeriodSubstituteMode.value = true;
    isSubstituteModalOpen.value = true;
};

const handleQuickSchedule = (payload: { linha: LineGridRow; dia: DayInfo }) => {
    if (!canManagePlanning.value) return;
    selectedSlotData.value = {
        slot: null,
        linha: payload.linha,
        dia: payload.dia,
    };
    isPeriodSubstituteMode.value = false;
    isSubstituteModalOpen.value = true;
};
</script>

<template>
    <Head title="Planejamento de Linhas & Escalas" />

    <AuthenticatedLayout>
        <template #header>
            <PlanningHeader
                :periodo="periodo"
                @open-generate="isGenerateModalOpen = true"
                @open-substitute-period="openSubstitutePeriod"
            />
        </template>

        <div class="space-y-6 py-6">
            <!-- 1. Grid de Estatísticas e Alertas de Escala -->
            <PlanningStatsGrid :stats="stats" />

            <!-- 2. Barra de Filtro de Mês, Ano e Rota -->
            <PlanningFilterBar
                :filters="currentFilters"
                :options="options"
                @update:filters="currentFilters = $event"
                @apply="applyFilters"
                @reset="resetFilters"
            />

            <!-- 3. Grade Matricial Mensal / Calendário de Escalas -->
            <PlanningCalendarGrid
                :grade="grade"
                :dias-do-mes="dias_do_mes"
                @click-cell="handleCellClick"
                @quick-schedule="handleQuickSchedule"
            />
        </div>

        <!-- 4. Modal para Geração em Lote Automatizada -->
        <PlanningGenerateModal
            :show="isGenerateModalOpen"
            :options="options"
            :current-mes="periodo.mes"
            :current-ano="periodo.ano"
            @close="isGenerateModalOpen = false"
            @generated="applyFilters"
        />

        <!-- 5. Modal para Substituição de Condutor (Individual ou Período) -->
        <PlanningSubstituteModal
            :show="isSubstituteModalOpen"
            :options="options"
            :selected-slot="selectedSlotData"
            :is-period-mode="isPeriodSubstituteMode"
            @close="isSubstituteModalOpen = false"
            @saved="applyFilters"
        />
    </AuthenticatedLayout>
</template>
