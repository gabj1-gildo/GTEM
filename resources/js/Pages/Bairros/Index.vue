<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type {
    BairroFilters,
    BairroItem,
    BairroPagination,
    BairroStats,
} from '@/types/bairro';
import { Head, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

import BairroDeleteModal from './Partials/BairroDeleteModal.vue';
import BairroFilterBar from './Partials/BairroFilterBar.vue';
import BairroFormModal from './Partials/BairroFormModal.vue';
import BairroHeader from './Partials/BairroHeader.vue';
import BairroStatsGrid from './Partials/BairroStatsGrid.vue';
import BairroTable from './Partials/BairroTable.vue';

const props = defineProps<{
    bairros: BairroPagination;
    stats: BairroStats;
    filters: BairroFilters;
}>();

const currentFilters = ref<BairroFilters>({ ...props.filters });

watch(
    () => props.filters,
    (newFilters) => {
        currentFilters.value = { ...newFilters };
    },
    { deep: true }
);

const applyFilters = () => {
    router.get(route('bairros.index'), currentFilters.value as any, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const resetFilters = () => {
    currentFilters.value = {};
    applyFilters();
};

const isFormModalOpen = ref(false);
const editingBairro = ref<BairroItem | null>(null);

const isDeleteModalOpen = ref(false);
const deletingBairro = ref<BairroItem | null>(null);

const openCreate = () => {
    editingBairro.value = null;
    isFormModalOpen.value = true;
};

const openEdit = (bairro: BairroItem) => {
    editingBairro.value = bairro;
    isFormModalOpen.value = true;
};

const openDelete = (bairro: BairroItem) => {
    deletingBairro.value = bairro;
    isDeleteModalOpen.value = true;
};
</script>

<template>
    <Head title="Bairros & Comunidades Rurais - GTEM" />

    <AuthenticatedLayout>
        <template #header>
            <BairroHeader @open-create="openCreate" />
        </template>

        <div class="space-y-6 py-6">
            <!-- 1. Estatísticas Territoriais -->
            <BairroStatsGrid :stats="stats" />

            <!-- 2. Filtros de Pesquisa e Zona -->
            <BairroFilterBar
                :filters="currentFilters"
                @update:filters="currentFilters = $event"
                @apply="applyFilters"
                @reset="resetFilters"
            />

            <!-- 3. Tabela de Comunidades e Bairros -->
            <BairroTable
                :bairros="bairros"
                @edit="openEdit"
                @delete="openDelete"
            />
        </div>

        <!-- 4. Modal de Criação / Edição -->
        <BairroFormModal
            :show="isFormModalOpen"
            :bairro="editingBairro"
            @close="isFormModalOpen = false"
            @saved="applyFilters"
        />

        <!-- 5. Modal de Exclusão -->
        <BairroDeleteModal
            :show="isDeleteModalOpen"
            :bairro="deletingBairro"
            @close="isDeleteModalOpen = false"
            @deleted="applyFilters"
        />
    </AuthenticatedLayout>
</template>
