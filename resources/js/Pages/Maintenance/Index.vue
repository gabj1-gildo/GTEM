<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type {
    MaintenanceFilters,
    MaintenanceOrder,
    MaintenancePagination,
    MaintenanceStats,
    MaintenanceVehicleOption,
} from '@/types/maintenance';
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';

import MaintenanceFilterBar from './Partials/MaintenanceFilterBar.vue';
import MaintenanceFormModal from './Partials/MaintenanceFormModal.vue';
import MaintenanceHeader from './Partials/MaintenanceHeader.vue';
import MaintenanceOilRadar from './Partials/MaintenanceOilRadar.vue';
import MaintenanceStatsGrid from './Partials/MaintenanceStatsGrid.vue';
import MaintenanceTable from './Partials/MaintenanceTable.vue';
import OilChangeModal from './Partials/OilChangeModal.vue';

const props = defineProps<{
    maintenances: MaintenancePagination;
    stats: MaintenanceStats;
    filters: MaintenanceFilters;
    veiculos_alerta_oleo: MaintenanceVehicleOption[];
    options: {
        veiculos: MaintenanceVehicleOption[];
    };
}>();

const currentFilters = ref<MaintenanceFilters>({ ...props.filters });

const applyFilters = () => {
    router.get(route('manutencoes.index'), currentFilters.value as any, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const resetFilters = () => {
    currentFilters.value = {};
    applyFilters();
};

const filterByVehicle = (veiculoId: number) => {
    if (String(currentFilters.value.veiculo_id) === String(veiculoId)) {
        currentFilters.value.veiculo_id = '';
    } else {
        currentFilters.value.veiculo_id = String(veiculoId);
    }
    applyFilters();
};

const isFormOpen = ref(false);
const isOilChangeOpen = ref(false);
const selectedVehicleForOil = ref<MaintenanceVehicleOption | null>(null);

const openOilChangeModal = (vehicle?: MaintenanceVehicleOption | null) => {
    selectedVehicleForOil.value = vehicle || null;
    isOilChangeOpen.value = true;
};

const handleDelete = (order: MaintenanceOrder) => {
    if (confirm(`Tem certeza que deseja excluir a ordem de manutenção ${order.numero_ordem || `#${order.id}`}?`)) {
        router.delete(route('manutencoes.destroy', order.id), {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <Head title="Gestão de Manutenções & O.S." />

    <AuthenticatedLayout>
        <template #header>
            <MaintenanceHeader
                @open-create="isFormOpen = true"
                @open-oil-change="openOilChangeModal(null)"
            />
        </template>

        <div class="space-y-6 py-6">
            <MaintenanceStatsGrid :stats="stats" />

            <!-- Seção Colapsável de Monitoramento de Troca de Óleo (Exibe 3 cards por padrão) -->
            <MaintenanceOilRadar
                :vehicles="options.veiculos"
                :selected-veiculo-id="currentFilters.veiculo_id"
                @filter-vehicle="filterByVehicle"
                @open-oil-change="openOilChangeModal"
            />

            <!-- Barra de Filtros das Ordens de Serviço -->
            <MaintenanceFilterBar
                :filters="currentFilters"
                :veiculos="options.veiculos"
                @update:filters="currentFilters = $event"
                @apply="applyFilters"
                @reset="resetFilters"
            />

            <MaintenanceTable
                :pagination="maintenances"
                @delete="handleDelete"
            />
        </div>

        <MaintenanceFormModal
            :show="isFormOpen"
            :veiculos="options.veiculos"
            @close="isFormOpen = false"
            @saved="isFormOpen = false"
        />

        <OilChangeModal
            :show="isOilChangeOpen"
            :veiculos="options.veiculos"
            :initial-vehicle="selectedVehicleForOil"
            @close="isOilChangeOpen = false"
            @saved="isOilChangeOpen = false"
        />
    </AuthenticatedLayout>
</template>
