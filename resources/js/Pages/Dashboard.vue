<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type { DashboardMetrics } from '@/types/dashboard';
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import DashboardEnrollmentManagement from './Dashboard/Partials/DashboardEnrollmentManagement.vue';
import DashboardHeader from './Dashboard/Partials/DashboardHeader.vue';
import DashboardKpiGrid from './Dashboard/Partials/DashboardKpiGrid.vue';
import DashboardOperationsTracking from './Dashboard/Partials/DashboardOperationsTracking.vue';
import DashboardPreventiveRadar from './Dashboard/Partials/DashboardPreventiveRadar.vue';
import DashboardQuickActions from './Dashboard/Partials/DashboardQuickActions.vue';
import DashboardRecentMaintenances from './Dashboard/Partials/DashboardRecentMaintenances.vue';
import DashboardRoutesOccupancy from './Dashboard/Partials/DashboardRoutesOccupancy.vue';

defineProps<{
    metrics: DashboardMetrics;
}>();

const page = usePage<any>();
const userRole = computed(() => page.props.auth?.user?.role || 'admin');
const isAdminOrAtendente = computed(() => ['admin', 'atendente'].includes(userRole.value));
</script>

<template>
    <Head title="Painel do Transporte Escolar" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- 1. Cabeçalho com Breadcrumbs, Ano Letivo e Data -->
            <DashboardHeader />

            <!-- 2. Grade de Indicadores Principais (4 KPIs adaptados por papel) -->
            <DashboardKpiGrid :metrics="metrics" />

            <!-- 3. Ações Operacionais Rápidas (Acesso Rápido) -->
            <DashboardQuickActions />

            <!-- 4. Seção Dupla: Acompanhamento da Operação + Gestão de Matrículas -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <div :class="isAdminOrAtendente ? 'lg:col-span-7' : 'lg:col-span-12'">
                    <DashboardOperationsTracking />
                </div>
                <div v-if="isAdminOrAtendente" class="lg:col-span-5">
                    <DashboardEnrollmentManagement />
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
