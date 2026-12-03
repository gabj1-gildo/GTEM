<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type { AnoLetivoItem, AnoLetivoStats } from '@/types/ano-letivo';
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';

import AnoLetivoFormModal from './Partials/AnoLetivoFormModal.vue';
import AnoLetivoHeader from './Partials/AnoLetivoHeader.vue';
import AnoLetivoStatsGrid from './Partials/AnoLetivoStatsGrid.vue';
import AnoLetivoTable from './Partials/AnoLetivoTable.vue';

defineProps<{
    anosLetivos: AnoLetivoItem[];
    stats: AnoLetivoStats;
}>();

const isFormOpen = ref(false);
const editingAnoLetivo = ref<AnoLetivoItem | null>(null);

const openCreate = () => {
    editingAnoLetivo.value = null;
    isFormOpen.value = true;
};

const openEdit = (item: AnoLetivoItem) => {
    editingAnoLetivo.value = item;
    isFormOpen.value = true;
};

const refreshData = () => {
    router.reload();
};
</script>

<template>
    <Head title="Gestão dos Anos Letivos & Ciclos" />

    <AuthenticatedLayout>
        <div class="pb-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <!-- 1. Cabeçalho com Ação -->
                <AnoLetivoHeader @open-create="openCreate" />

                <!-- 2. Grid de Estatísticas dos Anos Letivos -->
                <AnoLetivoStatsGrid :stats="stats" />

                <!-- 3. Tabela de Anos Letivos & Operações -->
                <AnoLetivoTable
                    :anos-letivos="anosLetivos"
                    @edit="openEdit"
                />
            </div>
        </div>

        <!-- 4. Modal de Criação / Edição -->
        <AnoLetivoFormModal
            :show="isFormOpen"
            :ano-letivo="editingAnoLetivo"
            @close="isFormOpen = false"
            @saved="refreshData"
        />
    </AuthenticatedLayout>
</template>
