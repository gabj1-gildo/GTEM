<script setup lang="ts">
import StatWidget from '@/Components/StatWidget.vue';
import type { RouteStats } from '@/types/route';
import { AlertTriangle, Bus, Compass, MapPin } from 'lucide-vue-next';

defineProps<{
    stats: RouteStats;
}>();
</script>

<template>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <StatWidget
            title="Total de Rotas"
            :value="stats.total"
            description="Itinerários escolares oficiais"
            variant="indigo"
        >
            <template #icon>
                <Compass class="h-5 w-5" />
            </template>
        </StatWidget>

        <StatWidget
            title="Rotas Rurais"
            :value="stats.rurais"
            description="Comunidades, fazendas e distritos"
            variant="emerald"
        >
            <template #icon>
                <MapPin class="h-5 w-5" />
            </template>
        </StatWidget>

        <StatWidget
            title="Rotas Urbanas"
            :value="stats.urbanas"
            description="Bairros e perímetros urbanos"
            variant="slate"
        >
            <template #icon>
                <Bus class="h-5 w-5" />
            </template>
        </StatWidget>

        <StatWidget
            title="Linhas Lotadas (100%)"
            :value="stats.lotadas"
            description="Atingiram capacidade máxima (RN-01)"
            variant="rose"
        >
            <template #icon>
                <AlertTriangle class="h-5 w-5" />
            </template>
        </StatWidget>
    </div>
</template>
