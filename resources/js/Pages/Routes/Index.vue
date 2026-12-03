<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type {
    OptionBairro,
    OptionDriver,
    OptionEscola,
    OptionVehicle,
    RouteFilters,
    RouteItem,
    RouteStats,
} from '@/types/route';
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';

import RouteCardGrid from './Partials/RouteCardGrid.vue';
import RouteDetailModal from './Partials/RouteDetailModal.vue';
import RouteEmptyYearBanner from './Partials/RouteEmptyYearBanner.vue';
import RouteFilterBar from './Partials/RouteFilterBar.vue';
import RouteFormModal from './Partials/RouteFormModal.vue';
import RouteHeader from './Partials/RouteHeader.vue';
import RouteStatsGrid from './Partials/RouteStatsGrid.vue';

const props = defineProps<{
    routes: RouteItem[];
    stats: RouteStats;
    filters: RouteFilters;
    options: {
        veiculos: OptionVehicle[];
        motoristas: OptionDriver[];
        bairros?: OptionBairro[];
        escolas?: OptionEscola[];
    };
}>();

const currentFilters = ref<RouteFilters>({ ...props.filters });

const applyFilters = () => {
    router.get(route('linhas.index'), currentFilters.value as any, {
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
const editingRoute = ref<RouteItem | null>(null);

const isDetailOpen = ref(false);
const selectedRouteId = ref<number | null>(null);

const openCreate = () => {
    editingRoute.value = null;
    isFormOpen.value = true;
};

const openEdit = (routeItem: RouteItem) => {
    editingRoute.value = routeItem;
    isFormOpen.value = true;
};

const openDetails = (routeItem: RouteItem) => {
    selectedRouteId.value = routeItem.id;
    isDetailOpen.value = true;
};

const handleDelete = (routeItem: RouteItem) => {
    if (confirm(`Deseja realmente inativar a rota ${routeItem.nome}?`)) {
        router.delete(route('linhas.destroy', routeItem.id), {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <Head title="Linhas & Itinerários de Transporte" />

    <AuthenticatedLayout>
        <div class="pb-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <!-- 1. Cabeçalho com Ação -->
                <RouteHeader @open-create="openCreate" />

                <!-- 2. Grid de KPIs de Rotas e Lotação -->
                <RouteStatsGrid :stats="stats" />

                <!-- 3. Barra de Busca e Filtros -->
                <RouteFilterBar
                    v-model:filters="currentFilters"
                    @apply="applyFilters"
                    @reset="resetFilters"
                />

                <!-- 3.1. Banner de Importação para Ano Vazio quando há rotas no ano anterior -->
                <RouteEmptyYearBanner
                    v-if="routes.length === 0 && (stats.rotas_ano_anterior_count ?? 0) > 0"
                    :ano-letivo="stats.ano_letivo || 2026"
                    :rotas-ano-anterior-count="stats.rotas_ano_anterior_count ?? 0"
                    @cloned="applyFilters"
                />

                <!-- 4. Grid de Cards das Rotas -->
                <RouteCardGrid
                    :routes="routes"
                    @view-details="openDetails"
                    @edit="openEdit"
                    @delete="handleDelete"
                />
            </div>
        </div>

        <!-- 5. Modal de Cadastro e Edição de Rota -->
        <RouteFormModal
            :show="isFormOpen"
            :route-data="editingRoute"
            :ano-letivo="stats.ano_letivo || 2026"
            :veiculos="options.veiculos"
            :motoristas="options.motoristas"
            :bairros="options.bairros || []"
            :escolas="options.escolas || []"
            @close="isFormOpen = false"
            @saved="applyFilters"
        />

        <!-- 6. Modal de Passageiros e Itinerário -->
        <RouteDetailModal
            :show="isDetailOpen"
            :route-id="selectedRouteId"
            @close="isDetailOpen = false"
        />
    </AuthenticatedLayout>
</template>
