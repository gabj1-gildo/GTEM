<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { useFormatters } from '@/Composables/useFormatters';
import type { RouteItem } from '@/types/route';
import { usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Bus,
    Clock,
    Edit3,
    Eye,
    MapPin,
    Trash2,
    User,
    Users,
} from 'lucide-vue-next';
import { computed } from 'vue';

defineProps<{
    routes: RouteItem[];
}>();

defineEmits<{
    (e: 'view-details', route: RouteItem): void;
    (e: 'edit', route: RouteItem): void;
    (e: 'delete', route: RouteItem): void;
}>();

const { formatPlaca } = useFormatters();
const page = usePage<any>();
const canManageRoutes = computed(() => {
    const role = page.props.auth?.user?.role || 'atendente';
    return ['admin', 'atendente'].includes(role);
});

const getProgressBarColor = (percentage: number) => {
    if (percentage >= 100) return 'bg-rose-500';
    if (percentage >= 80) return 'bg-amber-500';
    return 'bg-emerald-500';
};
</script>

<template>
    <div>
        <div v-if="routes.length === 0" class="rounded-md border border-slate-200/80 bg-white p-8 dark:border-slate-800 dark:bg-slate-900">
            <EmptyState
                title="Nenhuma rota encontrada"
                description="Tente ajustar os termos de pesquisa ou filtros de lotação."
            />
        </div>

        <div v-else class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
            <div
                v-for="route in routes"
                :key="route.id"
                class="flex flex-col justify-between rounded-md border border-slate-200/80 bg-white p-5 shadow-xs transition hover:border-slate-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-slate-700"
            >
                <div>
                    <!-- Header do Card -->
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="inline-flex rounded bg-indigo-50 p-1.5 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-400">
                                    <MapPin class="h-4 w-4" />
                                </span>
                                <h3 class="text-base font-bold text-slate-900 dark:text-white">
                                    {{ route.nome }}
                                </h3>
                            </div>
                            <span v-if="route.km_estimada" class="mt-1 block text-xs text-slate-400">
                                Extensão estimada: {{ route.km_estimada }} km
                            </span>
                        </div>

                        <div class="flex items-center gap-1.5 flex-wrap justify-end">
                            <BaseBadge :variant="route.tipo_itinerario === 'RURAL' ? 'success' : 'info'">
                                {{ route.tipo_itinerario }}
                            </BaseBadge>
                            <BaseBadge variant="neutral">
                                {{ route.turno === 'MANHA' ? 'Matutino' : route.turno === 'TARDE' ? 'Vespertino' : route.turno === 'NOITE' ? 'Noturno' : 'Integral' }}
                            </BaseBadge>
                        </div>
                    </div>

                    <!-- Informações Operacionais (Veículo e Motorista) -->
                    <div class="mt-4 space-y-2.5 rounded-md bg-slate-50 p-3.5 text-xs dark:bg-slate-850">
                        <!-- Veículo -->
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2 text-slate-600 dark:text-slate-400">
                                <Bus class="h-3.5 w-3.5 text-slate-400" />
                                <span>Veículo:</span>
                            </div>
                            <div v-if="route.veiculo" class="flex items-center gap-1.5 font-semibold text-slate-800 dark:text-slate-200">
                                <span class="rounded-sm border border-slate-300 bg-white px-1.5 py-0.5 font-mono text-[10px] dark:border-slate-700 dark:bg-slate-800">
                                    {{ formatPlaca(route.veiculo.placa) }}
                                </span>
                                <span>{{ route.veiculo.modelo }}</span>
                            </div>
                            <span v-else class="text-amber-600 font-medium dark:text-amber-400">Não designado</span>
                        </div>

                        <!-- Motorista -->
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2 text-slate-600 dark:text-slate-400">
                                <User class="h-3.5 w-3.5 text-slate-400" />
                                <span>Motorista:</span>
                            </div>
                            <span v-if="route.motorista" class="font-semibold text-slate-800 dark:text-slate-200">
                                {{ route.motorista.nome }}
                            </span>
                            <span v-else class="text-amber-600 font-medium dark:text-amber-400">Não escalado</span>
                        </div>
                    </div>

                    <!-- Barra de Ocupação e Lotação (RN-01) -->
                    <div class="mt-5 space-y-1.5">
                        <div class="flex items-center justify-between text-xs">
                            <div class="flex items-center gap-1 font-medium text-slate-600 dark:text-slate-400">
                                <Users class="h-3.5 w-3.5" />
                                <span>Lotação:</span>
                                <span class="font-bold text-slate-900 dark:text-white">
                                    {{ route.alunos_matriculados }} / {{ route.capacidade }}
                                </span>
                            </div>

                            <span
                                class="font-bold"
                                :class="route.is_lotada ? 'text-rose-600 dark:text-rose-400' : 'text-slate-600 dark:text-slate-300'"
                            >
                                {{ route.percentual_ocupacao }}%
                            </span>
                        </div>

                        <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                            <div
                                class="h-full rounded-full transition-all duration-500"
                                :class="getProgressBarColor(route.percentual_ocupacao)"
                                :style="{ width: `${route.percentual_ocupacao}%` }"
                            />
                        </div>

                        <div class="flex items-center justify-between text-[11px] text-slate-400">
                            <span>
                                {{ route.is_lotada ? 'Capacidade esgotada' : `${route.vagas_restantes} vagas livres` }}
                            </span>

                            <span v-if="route.alunos_espera > 0" class="inline-flex items-center font-bold text-amber-600 dark:text-amber-400">
                                <Clock class="mr-1 h-3 w-3" />
                                {{ route.alunos_espera }} na espera
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Footer do Card com Ações -->
                <div class="mt-6 flex items-center justify-between border-t border-slate-100 pt-3 dark:border-slate-800">
                    <button
                        class="inline-flex items-center text-xs font-semibold text-indigo-600 hover:text-indigo-700 dark:text-indigo-400 dark:hover:text-indigo-300"
                        @click="$emit('view-details', route)"
                    >
                        <Eye class="mr-1.5 h-3.5 w-3.5" />
                        Ver Passageiros ({{ route.alunos_matriculados }})
                    </button>

                    <div v-if="canManageRoutes" class="flex items-center gap-1">
                        <button
                            title="Editar Rota"
                            class="rounded p-1.5 text-slate-400 hover:bg-slate-100 hover:text-amber-600 dark:hover:bg-slate-800 dark:hover:text-amber-400"
                            @click="$emit('edit', route)"
                        >
                            <Edit3 class="h-4 w-4" />
                        </button>
                        <button
                            title="Inativar Rota"
                            class="rounded p-1.5 text-slate-400 hover:bg-slate-100 hover:text-rose-600 dark:hover:bg-slate-800 dark:hover:text-rose-400"
                            @click="$emit('delete', route)"
                        >
                            <Trash2 class="h-4 w-4" />
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
