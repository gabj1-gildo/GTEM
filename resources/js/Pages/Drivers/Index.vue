<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type {
    Driver,
    DriverFilters,
    DriverPagination,
    DriverStats,
    EscalaItem,
    LinhaOption,
    MonitorItem,
    RadarAlertItem,
    VeiculoOption,
} from '@/types/driver';
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';

import DriverFilterBar from './Partials/DriverFilterBar.vue';
import DriverFormModal from './Partials/DriverFormModal.vue';
import DriverHeader from './Partials/DriverHeader.vue';
import DriverRadarAlerts from './Partials/DriverRadarAlerts.vue';
import DriverStatsGrid from './Partials/DriverStatsGrid.vue';
import DriverTable from './Partials/DriverTable.vue';
import EscalaModal from './Partials/EscalaModal.vue';
import MonitorModal from './Partials/MonitorModal.vue';
import MonitorTable from './Partials/MonitorTable.vue';

const props = defineProps<{
    drivers: DriverPagination;
    filters: DriverFilters;
    stats: DriverStats;
    radarAlertas: RadarAlertItem[];
    options: {
        monitores: MonitorItem[];
        linhas: LinhaOption[];
        veiculos: VeiculoOption[];
    };
    escalasRecentes: EscalaItem[];
}>();

const currentFilters = ref<DriverFilters>({ ...props.filters });

const applyFilters = () => {
    router.get(route('motoristas.index'), currentFilters.value as any, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const resetFilters = () => {
    currentFilters.value = {};
    applyFilters();
};

// Abas unificadas: Equipe de Rota (Motoristas & Monitores)
const activeTab = ref<'motoristas' | 'monitores'>('motoristas');

// Modais
const isDriverModalOpen = ref(false);
const editingDriver = ref<Driver | null>(null);

const isMonitorModalOpen = ref(false);
const editingMonitor = ref<MonitorItem | null>(null);
const isEscalaModalOpen = ref(false);

const openCreateDriver = () => {
    editingDriver.value = null;
    isDriverModalOpen.value = true;
};

const openEditDriver = (driver: Driver) => {
    editingDriver.value = driver;
    isDriverModalOpen.value = true;
};

const openCreateMonitor = () => {
    editingMonitor.value = null;
    isMonitorModalOpen.value = true;
};

const openEditMonitor = (monitor: MonitorItem) => {
    editingMonitor.value = monitor;
    isMonitorModalOpen.value = true;
};

const handleToggleMonitorStatus = (monitor: MonitorItem) => {
    const acao = monitor.status === 'ATIVO' ? 'inativar' : 'reativar';
    if (confirm(`Deseja ${acao} o monitor escolar ${monitor.nome}?`)) {
        router.delete(route('monitores.destroy', monitor.id), {
            preserveScroll: true,
        });
    }
};

const selectDriverFromRadar = (driverId: number) => {
    const driver = props.drivers.data.find((d) => d.id === driverId);
    if (driver) {
        openEditDriver(driver);
    } else {
        currentFilters.value.search = String(driverId);
        applyFilters();
    }
};

const handleDelete = (driver: Driver) => {
    if (confirm(`Tem certeza que deseja inativar o cadastro do motorista ${driver.nome}?`)) {
        router.delete(route('motoristas.destroy', driver.id), {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <Head title="Motoristas, Monitores & Escalas" />

    <AuthenticatedLayout>
        <template #header>
            <DriverHeader
                @open-create-driver="openCreateDriver"
                @open-create-monitor="openCreateMonitor"
                @open-escala="isEscalaModalOpen = true"
            />
        </template>

        <div class="space-y-6 py-6">
            <DriverStatsGrid :stats="stats" />

            <!-- Seletor Unificado: Motoristas vs Monitores Escolares -->
            <div class="flex items-center gap-2 border-b border-slate-200 dark:border-slate-800">
                <button
                    type="button"
                    class="border-b-2 px-4 py-2.5 text-xs font-bold uppercase tracking-wider transition"
                    :class="activeTab === 'motoristas'
                        ? 'border-blue-600 text-blue-600 dark:border-blue-400 dark:text-blue-400'
                        : 'border-transparent text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200'"
                    @click="activeTab = 'motoristas'"
                >
                    Motoristas da Frota ({{ stats.total_motoristas }})
                </button>
                <button
                    type="button"
                    class="border-b-2 px-4 py-2.5 text-xs font-bold uppercase tracking-wider transition"
                    :class="activeTab === 'monitores'
                        ? 'border-emerald-600 text-emerald-600 dark:border-emerald-400 dark:text-emerald-400'
                        : 'border-transparent text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200'"
                    @click="activeTab = 'monitores'"
                >
                    Monitores Escolares ({{ options.monitores.length }})
                </button>
            </div>

            <template v-if="activeTab === 'motoristas'">
                <DriverRadarAlerts
                    :alerts="radarAlertas"
                    @select-driver="selectDriverFromRadar"
                />

                <DriverFilterBar
                    :filters="currentFilters"
                    @update:filters="currentFilters = $event"
                    @apply="applyFilters"
                    @reset="resetFilters"
                />

                <DriverTable
                    :pagination="drivers"
                    @edit="openEditDriver"
                    @delete="handleDelete"
                />
            </template>

            <template v-else>
                <MonitorTable
                    :monitores="options.monitores"
                    @create="openCreateMonitor"
                    @edit="openEditMonitor"
                    @toggle-status="handleToggleMonitorStatus"
                />
            </template>
        </div>

        <DriverFormModal
            :show="isDriverModalOpen"
            :driver="editingDriver"
            :options="options"
            @close="isDriverModalOpen = false"
            @saved="isDriverModalOpen = false"
        />

        <MonitorModal
            :show="isMonitorModalOpen"
            :monitor="editingMonitor"
            :options="options"
            @close="isMonitorModalOpen = false"
            @saved="isMonitorModalOpen = false"
        />

        <EscalaModal
            :show="isEscalaModalOpen"
            :drivers="drivers.data"
            :monitores="options.monitores"
            :linhas="options.linhas"
            :veiculos="options.veiculos"
            :escalas="escalasRecentes"
            @close="isEscalaModalOpen = false"
        />
    </AuthenticatedLayout>
</template>
