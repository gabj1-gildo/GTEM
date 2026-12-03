<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type {
    AuditFilters,
    AuditLogItem,
    AuditOptions,
    AuditPagination,
    AuditStats,
} from '@/types/audit';
import { Head, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

import AuditDetailModal from './Partials/AuditDetailModal.vue';
import AuditFilterBar from './Partials/AuditFilterBar.vue';
import AuditHeader from './Partials/AuditHeader.vue';
import AuditStatsGrid from './Partials/AuditStatsGrid.vue';
import AuditTimelineTable from './Partials/AuditTimelineTable.vue';

const props = defineProps<{
    logs: AuditPagination;
    stats: AuditStats;
    filters: AuditFilters;
    options: AuditOptions;
}>();

const currentFilters = ref<AuditFilters>({ ...props.filters });

watch(
    () => props.filters,
    (newFilters) => {
        currentFilters.value = { ...newFilters };
    },
    { deep: true }
);

const applyFilters = () => {
    router.get(route('auditoria.index'), currentFilters.value as any, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const resetFilters = () => {
    currentFilters.value = {};
    applyFilters();
};

const selectedLog = ref<AuditLogItem | null>(null);
const isDetailModalOpen = ref(false);

const openSnapshotModal = (log: AuditLogItem) => {
    selectedLog.value = log;
    isDetailModalOpen.value = true;
};
</script>

<template>
    <Head title="Trilha de Auditoria & Segurança Operacional" />

    <AuthenticatedLayout>
        <template #header>
            <AuditHeader :filters="currentFilters" />
        </template>

        <div class="space-y-6 py-6">
            <!-- 1. Estatísticas Operacionais -->
            <AuditStatsGrid :stats="stats" />

            <!-- 2. Filtros Multi-critério -->
            <AuditFilterBar
                :filters="currentFilters"
                :options="options"
                @update:filters="currentFilters = $event"
                @apply="applyFilters"
                @reset="resetFilters"
            />

            <!-- 3. Tabela de Linha do Tempo e Snapshots -->
            <AuditTimelineTable
                :logs="logs"
                @view-snapshot="openSnapshotModal"
            />
        </div>

        <!-- 4. Modal de Visualização da Fotografia (Snapshot Antes vs Depois) -->
        <AuditDetailModal
            :show="isDetailModalOpen"
            :log="selectedLog"
            @close="isDetailModalOpen = false"
        />
    </AuthenticatedLayout>
</template>
