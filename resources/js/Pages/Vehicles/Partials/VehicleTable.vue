<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import BaseButton from '@/Components/BaseButton.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { useFormatters } from '@/Composables/useFormatters';
import type { Vehicle, VehiclePagination } from '@/types/vehicle';
import { Link, usePage } from '@inertiajs/vue3';
import { AlertCircle, Bus, CheckCircle2, Edit3, Eye, Trash2, Wrench } from 'lucide-vue-next';
import { computed } from 'vue';

defineProps<{
    pagination: VehiclePagination;
}>();

defineEmits<{
    (e: 'view-details', vehicle: Vehicle): void;
    (e: 'edit', vehicle: Vehicle): void;
    (e: 'delete', vehicle: Vehicle): void;
}>();

const { formatPlaca, formatKm } = useFormatters();
const page = usePage<any>();
const canManageVehicles = computed(() => {
    const role = page.props.auth?.user?.role || 'atendente';
    return ['admin', 'gestor_frota', 'atendente'].includes(role);
});

const getStatusBadge = (status: string) => {
    switch (status) {
        case 'OPERACIONAL':
            return { variant: 'success' as const, label: 'Operacional' };
        case 'MANUTENCAO':
            return { variant: 'warning' as const, label: 'Em Manutenção' };
        default:
            return { variant: 'danger' as const, label: 'Inativo' };
    }
};

const getOilStatus = (vehicle: Vehicle) => {
    if (!vehicle.controle_oleo) return null;
    const diff = vehicle.controle_oleo.km_proxima_troca - vehicle.km_atual;
    if (diff <= 0) {
        return {
            variant: 'danger' as const,
            label: `Troca Vencida (${Math.abs(diff)} km)`,
            icon: AlertCircle,
        };
    }
    if (diff <= 1000) {
        return {
            variant: 'warning' as const,
            label: `Vence em ${diff} km`,
            icon: AlertCircle,
        };
    }
    return {
        variant: 'neutral' as const,
        label: `Próx. ${formatKm(vehicle.controle_oleo.km_proxima_troca)}`,
        icon: CheckCircle2,
    };
};
</script>

<template>
    <div class="overflow-hidden rounded-md border border-slate-200/80 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div v-if="pagination.data.length === 0" class="p-8">
            <EmptyState
                title="Nenhum veículo encontrado"
                description="Tente ajustar os filtros de busca para encontrar o que procura."
            />
        </div>

        <div v-else class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600 dark:text-slate-300">
                <thead class="border-b border-slate-200 bg-slate-50/75 text-xs font-semibold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-400">
                    <tr>
                        <th class="px-6 py-4">Placa / Modelo</th>
                        <th class="px-6 py-4">Tipo & Capacidade</th>
                        <th class="px-6 py-4">Odômetro Atual</th>
                        <th class="px-6 py-4">Preventiva de Óleo</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4 text-right">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <tr
                        v-for="vehicle in pagination.data"
                        :key="vehicle.id"
                        class="transition hover:bg-slate-50/80 dark:hover:bg-slate-800/40"
                    >
                        <!-- Placa e Modelo -->
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="flex flex-col items-center justify-center rounded border border-slate-300 bg-slate-50 px-2.5 py-1 font-mono text-xs font-black tracking-wider text-slate-800 shadow-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                    <span class="text-[9px] font-semibold text-slate-400 uppercase">BRASIL</span>
                                    {{ formatPlaca(vehicle.placa) }}
                                </div>
                                <div>
                                    <div class="font-semibold text-slate-900 dark:text-white">
                                        {{ vehicle.modelo }}
                                    </div>
                                    <div class="text-xs text-slate-400">
                                        {{ vehicle.marca }} • Ano {{ vehicle.ano_fabricacao }}
                                        <span v-if="vehicle.e_contas" class="ml-1 text-slate-500 font-mono">
                                            (Patr: {{ vehicle.e_contas }})
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </td>

                        <!-- Tipo & Lotação -->
                        <td class="px-6 py-4">
                            <div class="font-medium text-slate-800 dark:text-slate-200">
                                {{ vehicle.tipo }}
                            </div>
                            <div class="text-xs text-slate-400">
                                Lotação: <span class="font-semibold text-indigo-600 dark:text-indigo-400">{{ vehicle.capacidade_passageiros }}</span> pass. • Tanque: <span class="font-semibold text-blue-600 dark:text-blue-400">{{ vehicle.capacidade_tanque || '-' }} L</span>
                            </div>
                        </td>

                        <!-- Odômetro -->
                        <td class="px-6 py-4 font-mono font-medium text-slate-700 dark:text-slate-300">
                            {{ formatKm(vehicle.km_atual) }}
                        </td>

                        <!-- Radar Óleo -->
                        <td class="px-6 py-4">
                            <div v-if="getOilStatus(vehicle)">
                                <BaseBadge :variant="getOilStatus(vehicle)!.variant">
                                    <component :is="getOilStatus(vehicle)!.icon" class="mr-1 h-3.5 w-3.5" />
                                    {{ getOilStatus(vehicle)!.label }}
                                </BaseBadge>
                            </div>
                            <span v-else class="text-xs text-slate-400">Não configurado</span>
                        </td>

                        <!-- Status Operacional -->
                        <td class="px-6 py-4">
                            <BaseBadge :variant="getStatusBadge(vehicle.status).variant">
                                {{ getStatusBadge(vehicle.status).label }}
                            </BaseBadge>
                        </td>

                        <!-- Ações -->
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-1.5">
                                <button
                                    title="Visualizar Detalhes & Manutenções"
                                    class="rounded p-1.5 text-slate-500 hover:bg-slate-100 hover:text-indigo-600 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-indigo-400"
                                    @click="$emit('view-details', vehicle)"
                                >
                                    <Eye class="h-4 w-4" />
                                </button>
                                <button
                                    v-if="canManageVehicles"
                                    title="Editar Dados do Veículo"
                                    class="rounded p-1.5 text-slate-500 hover:bg-slate-100 hover:text-amber-600 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-amber-400"
                                    @click="$emit('edit', vehicle)"
                                >
                                    <Edit3 class="h-4 w-4" />
                                </button>
                                <button
                                    v-if="canManageVehicles"
                                    title="Inativar Veículo"
                                    class="rounded p-1.5 text-slate-500 hover:bg-slate-100 hover:text-rose-600 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-rose-400"
                                    @click="$emit('delete', vehicle)"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Paginação -->
        <div
            v-if="pagination.links && pagination.links.length > 3"
            class="flex items-center justify-between border-t border-slate-200 px-6 py-4 text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400"
        >
            <div>
                Exibindo <span class="font-medium text-slate-700 dark:text-slate-200">{{ pagination.data.length }}</span> de <span class="font-medium text-slate-700 dark:text-slate-200">{{ pagination.total }}</span> veículos
            </div>

            <div class="flex gap-1">
                <template v-for="(link, i) in pagination.links" :key="i">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        preserve-scroll
                        preserve-state
                        class="rounded-md px-3 py-1.5 font-medium transition"
                        :class="[
                            link.active
                                ? 'bg-indigo-600 text-white shadow-xs'
                                : 'bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700',
                        ]"
                        v-html="link.label"
                    />
                    <span
                        v-else
                        class="rounded-md px-3 py-1.5 font-medium text-slate-400 dark:text-slate-600"
                        v-html="link.label"
                    />
                </template>
            </div>
        </div>
    </div>
</template>
