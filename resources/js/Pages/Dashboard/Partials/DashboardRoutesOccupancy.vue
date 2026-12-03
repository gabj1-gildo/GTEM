<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import type { RouteOccupancy } from '@/types/dashboard';
import { Bus, Users } from 'lucide-vue-next';

defineProps<{
    routes: RouteOccupancy[];
}>();
</script>

<template>
    <div
        class="rounded-md border border-slate-200/80 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900"
    >
        <div class="flex items-center justify-between border-b border-slate-100 pb-4 dark:border-slate-800">
            <div>
                <h2 class="text-base font-bold text-slate-900 dark:text-white">
                    Capacidade & Ocupação das Linhas
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Balanço de vagas x alunos matriculados por itinerário (RN-01)
                </p>
            </div>
            <div class="flex items-center gap-2">
                <BaseBadge variant="neutral">
                    {{ routes.length }} Linhas Mapeadas
                </BaseBadge>
            </div>
        </div>

        <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div
                v-for="route in routes"
                :key="route.id"
                class="relative flex flex-col justify-between rounded-md border border-slate-200/80 bg-slate-50/70 p-4 transition-all hover:border-indigo-300 hover:bg-white hover:shadow-md dark:border-slate-700/80 dark:bg-slate-850 dark:hover:border-indigo-500/50 dark:hover:bg-slate-800"
            >
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <span class="text-xs font-black uppercase tracking-wider text-slate-900 dark:text-white">
                            {{ route.nome }}
                        </span>
                        <BaseBadge
                            :variant="route.vagas_restantes === 0 ? 'danger' : route.vagas_restantes <= 3 ? 'warning' : 'success'"
                        >
                            {{ route.vagas_restantes === 0 ? 'Lotado' : `${route.vagas_restantes} Vagas` }}
                        </BaseBadge>
                    </div>

                    <div class="mt-2 flex items-center gap-2 text-xs text-slate-600 dark:text-slate-400">
                        <Bus class="h-3.5 w-3.5 text-slate-400" />
                        <span>{{ route.veiculo_placa }} • {{ route.veiculo_modelo }}</span>
                    </div>

                    <div class="mt-1 flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                        <Users class="h-3.5 w-3.5 text-slate-400" />
                        <span>Motorista: {{ route.motorista }}</span>
                    </div>
                </div>

                <div class="mt-4">
                    <div class="flex items-center justify-between text-xs font-semibold">
                        <span class="text-slate-600 dark:text-slate-400">
                            {{ route.alunos_matriculados }} / {{ route.capacidade }} alunos
                        </span>
                        <span
                            :class="[
                                route.percentual_ocupacao >= 100
                                    ? 'text-rose-600 dark:text-rose-400 font-bold'
                                    : route.percentual_ocupacao >= 80
                                    ? 'text-amber-600 dark:text-amber-400'
                                    : 'text-indigo-600 dark:text-indigo-400',
                            ]"
                        >
                            {{ route.percentual_ocupacao }}%
                        </span>
                    </div>
                    <!-- Barra de Progresso Visual -->
                    <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700">
                        <div
                            class="h-full rounded-full transition-all duration-500"
                            :class="[
                                route.percentual_ocupacao >= 100
                                    ? 'bg-rose-500'
                                    : route.percentual_ocupacao >= 80
                                    ? 'bg-amber-500'
                                    : 'bg-indigo-600',
                            ]"
                            :style="{ width: `${route.percentual_ocupacao}%` }"
                        />
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
