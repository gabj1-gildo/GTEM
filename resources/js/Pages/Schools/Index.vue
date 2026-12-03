<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type {
    EscolaFilters,
    EscolaItem,
    EscolaPagination,
    EscolaStats,
} from '@/types/escola';
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';

import SchoolFilterBar from './Partials/SchoolFilterBar.vue';
import SchoolFormModal from './Partials/SchoolFormModal.vue';
import SchoolHeader from './Partials/SchoolHeader.vue';
import SchoolStatsGrid from './Partials/SchoolStatsGrid.vue';
import SchoolTable from './Partials/SchoolTable.vue';

const props = defineProps<{
    escolas: EscolaPagination;
    filters: EscolaFilters;
    stats: EscolaStats;
    bairros: Array<{ id: number; nome: string; zona: string }>;
    linhas: Array<{ id: number; nome: string; tipo_itinerario: string }>;
}>();

const isModalOpen = ref(false);
const selectedEscola = ref<EscolaItem | null>(null);

const handleNewSchool = () => {
    selectedEscola.value = null;
    isModalOpen.value = true;
};

const handleEditSchool = (escola: EscolaItem) => {
    selectedEscola.value = escola;
    isModalOpen.value = true;
};

const handleDeleteSchool = (escola: EscolaItem) => {
    if (confirm(`Tem certeza que deseja remover a escola "${escola.nome}"?`)) {
        router.delete(route('escolas.destroy', escola.id));
    }
};

const handleFilter = (filters: EscolaFilters) => {
    router.get(route('escolas.index'), filters as any, {
        preserveState: true,
        preserveScroll: true,
    });
};

const handleClearFilters = () => {
    router.get(route('escolas.index'), {}, {
        preserveState: true,
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Escolas e Zoneamento - GTEM" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- 1. Header com Título e Botão Nova Escola -->
            <SchoolHeader @new="handleNewSchool" />

            <!-- 2. Grid de Estatísticas e Metadados -->
            <SchoolStatsGrid :stats="stats" />

            <!-- 3. Barra de Filtros -->
            <SchoolFilterBar
                :filters="filters"
                @filter="handleFilter"
                @clear="handleClearFilters"
            />

            <!-- 4. Tabela de Escolas -->
            <SchoolTable
                :escolas="escolas"
                @edit="handleEditSchool"
                @delete="handleDeleteSchool"
            />

            <!-- 5. Modal de Cadastro e Edição -->
            <SchoolFormModal
                :show="isModalOpen"
                :escola="selectedEscola"
                @close="isModalOpen = false"
            />
        </div>
    </AuthenticatedLayout>
</template>
