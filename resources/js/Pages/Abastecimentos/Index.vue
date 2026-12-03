<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type {
    AbastecimentoDriverOption,
    AbastecimentoFilters,
    AbastecimentoItem,
    AbastecimentoPagination,
    AbastecimentoStats,
    AbastecimentoVehicleOption,
    FuelTypeOption,
} from '@/types/abastecimento';
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';

import AbastecimentoFilterBar from './Partials/AbastecimentoFilterBar.vue';
import AbastecimentoFormModal from './Partials/AbastecimentoFormModal.vue';
import AbastecimentoHeader from './Partials/AbastecimentoHeader.vue';
import AbastecimentoStatsGrid from './Partials/AbastecimentoStatsGrid.vue';
import AbastecimentoTable from './Partials/AbastecimentoTable.vue';

const props = defineProps<{
    abastecimentos: AbastecimentoPagination;
    filters: AbastecimentoFilters;
    stats: AbastecimentoStats;
    options: {
        veiculos: AbastecimentoVehicleOption[];
        motoristas: AbastecimentoDriverOption[];
        tipos_combustivel: FuelTypeOption[];
    };
}>();

const currentFilters = ref<AbastecimentoFilters>({ ...props.filters });

const applyFilters = () => {
    router.get(route('abastecimentos.index'), currentFilters.value as any, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const resetFilters = () => {
    currentFilters.value = {};
    applyFilters();
};

const isFormOpen = ref(false);
const editingAbastecimento = ref<AbastecimentoItem | null>(null);

const openCreate = () => {
    editingAbastecimento.value = null;
    isFormOpen.value = true;
};

const openEdit = (item: AbastecimentoItem) => {
    editingAbastecimento.value = item;
    isFormOpen.value = true;
};

const handleDelete = (item: AbastecimentoItem) => {
    if (confirm(`Deseja realmente excluir o abastecimento do veículo ${item.veiculo?.placa || ''} do dia ${item.data_abastecimento}?`)) {
        router.delete(route('abastecimentos.destroy', item.id), {
            preserveScroll: true,
            onSuccess: () => applyFilters(),
        });
    }
};
</script>

<template>
    <Head title="Controle de Abastecimentos" />

    <AuthenticatedLayout>
        <template #header>
            <AbastecimentoHeader @open-create="openCreate" />
        </template>

        <div class="space-y-6 py-6">
            <!-- 1. Grid de KPIs Estatísticos -->
            <AbastecimentoStatsGrid :stats="stats" />

            <!-- 2. Barra de Busca e Filtros Avançados -->
            <AbastecimentoFilterBar
                :filters="currentFilters"
                :veiculos="options.veiculos"
                :motoristas="options.motoristas"
                :tipos-combustivel="options.tipos_combustivel"
                @update:filters="currentFilters = $event"
                @apply="applyFilters"
                @reset="resetFilters"
            />

            <!-- 3. Tabela de Registros com Paginação -->
            <AbastecimentoTable
                :pagination="abastecimentos"
                @edit="openEdit"
                @delete="handleDelete"
            />
        </div>

        <!-- 4. Modal de Criação / Edição de Abastecimento -->
        <AbastecimentoFormModal
            :show="isFormOpen"
            :abastecimento="editingAbastecimento"
            :veiculos="options.veiculos"
            :motoristas="options.motoristas"
            :tipos-combustivel="options.tipos_combustivel"
            @close="isFormOpen = false"
            @saved="applyFilters"
        />
    </AuthenticatedLayout>
</template>
