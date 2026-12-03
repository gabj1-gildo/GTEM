<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type {
    RematriculaFilters,
    RematriculaPagination,
    RematriculaRequest,
    RematriculaStats,
} from '@/types/rematricula-admin';
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';

import AdminRematriculaDetailModal from './Partials/AdminRematriculaDetailModal.vue';
import AdminRematriculaFilterBar from './Partials/AdminRematriculaFilterBar.vue';
import AdminRematriculaHeader from './Partials/AdminRematriculaHeader.vue';
import AdminRematriculaStatsGrid from './Partials/AdminRematriculaStatsGrid.vue';
import AdminRematriculaTable from './Partials/AdminRematriculaTable.vue';

const props = defineProps<{
    rematriculas: RematriculaPagination;
    stats: RematriculaStats;
    filters: RematriculaFilters;
    linhas: Array<{ id: number; nome: string; tipo_itinerario: string }>;
    escolas?: Array<{ id: number; nome: string }>;
}>();

const currentFilters = ref<RematriculaFilters>({ ...props.filters });

const applyFilters = () => {
    router.get(route('admin.rematriculas.index'), currentFilters.value as any, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const resetFilters = () => {
    currentFilters.value = {};
    applyFilters();
};

const selectedRequest = ref<RematriculaRequest | null>(null);
const isDetailModalOpen = ref(false);

const openDetail = (req: RematriculaRequest) => {
    selectedRequest.value = req;
    isDetailModalOpen.value = true;
};
</script>

<template>
    <Head title="Homologação de Rematrículas - SEMED" />

    <AuthenticatedLayout>
        <template #header>
            <AdminRematriculaHeader />
        </template>

        <div class="space-y-6 py-6">
            <AdminRematriculaStatsGrid :stats="stats" />

            <AdminRematriculaFilterBar
                :filters="currentFilters"
                @update:filters="currentFilters = $event"
                @apply="applyFilters"
                @reset="resetFilters"
            />

            <AdminRematriculaTable
                :pagination="rematriculas"
                @view="openDetail"
            />
        </div>

        <AdminRematriculaDetailModal
            :show="isDetailModalOpen"
            :request="selectedRequest"
            :linhas="linhas"
            :escolas="escolas"
            @close="isDetailModalOpen = false"
            @updated="isDetailModalOpen = false"
        />
    </AuthenticatedLayout>
</template>
