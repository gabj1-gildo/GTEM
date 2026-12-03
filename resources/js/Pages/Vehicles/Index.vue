<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type { Vehicle, VehicleFilters, VehiclePagination, VehicleStats } from '@/types/vehicle';
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';

import VehicleDetailModal from './Partials/VehicleDetailModal.vue';
import VehicleFilterBar from './Partials/VehicleFilterBar.vue';
import VehicleFormModal from './Partials/VehicleFormModal.vue';
import VehicleHeader from './Partials/VehicleHeader.vue';
import VehicleStatsGrid from './Partials/VehicleStatsGrid.vue';
import VehicleTable from './Partials/VehicleTable.vue';

const props = defineProps<{
    vehicles: VehiclePagination;
    stats: VehicleStats;
    filters: VehicleFilters;
}>();

// Estado dos filtros
const currentFilters = ref<VehicleFilters>({ ...props.filters });

const applyFilters = () => {
    router.get(route('veiculos.index'), currentFilters.value as any, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const resetFilters = () => {
    currentFilters.value = {};
    applyFilters();
};

// Modais de Criação / Edição / Detalhes
const isFormOpen = ref(false);
const editingVehicle = ref<Vehicle | null>(null);

const isDetailOpen = ref(false);
const selectedVehicleId = ref<number | null>(null);

const openCreate = () => {
    editingVehicle.value = null;
    isFormOpen.value = true;
};

const openEdit = (vehicle: Vehicle) => {
    editingVehicle.value = vehicle;
    isFormOpen.value = true;
};

const openDetails = (vehicle: Vehicle) => {
    selectedVehicleId.value = vehicle.id;
    isDetailOpen.value = true;
};

const handleDelete = (vehicle: Vehicle) => {
    if (confirm(`Deseja realmente inativar o veículo placa ${vehicle.placa} (${vehicle.modelo})?`)) {
        router.delete(route('veiculos.destroy', vehicle.id), {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <Head title="Gestão da Frota Municipal" />

    <AuthenticatedLayout>
        <div class="pb-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <!-- 1. Cabeçalho com Ação -->
                <VehicleHeader @open-create="openCreate" />

                <!-- 2. Grid de KPIs da Frota -->
                <VehicleStatsGrid :stats="stats" />

                <!-- 3. Barra de Busca e Filtros -->
                <VehicleFilterBar
                    v-model:filters="currentFilters"
                    @apply="applyFilters"
                    @reset="resetFilters"
                />

                <!-- 4. Tabela de Veículos -->
                <VehicleTable
                    :pagination="vehicles"
                    @view-details="openDetails"
                    @edit="openEdit"
                    @delete="handleDelete"
                />
            </div>
        </div>

        <!-- 5. Modal de Cadastro & Edição -->
        <VehicleFormModal
            :show="isFormOpen"
            :vehicle="editingVehicle"
            @close="isFormOpen = false"
            @saved="applyFilters"
        />

        <!-- 6. Modal de Prontuário & Manutenções -->
        <VehicleDetailModal
            :show="isDetailOpen"
            :vehicle-id="selectedVehicleId"
            @close="isDetailOpen = false"
        />
    </AuthenticatedLayout>
</template>
