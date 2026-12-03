<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { useFormatters } from '@/Composables/useFormatters';
import type { MaintenanceOrder, MaintenancePagination } from '@/types/maintenance';
import { Link, usePage } from '@inertiajs/vue3';
import { Trash2, Wrench } from 'lucide-vue-next';
import { computed } from 'vue';

defineProps<{
    pagination: MaintenancePagination;
}>();

defineEmits<{
    (e: 'delete', order: MaintenanceOrder): void;
}>();

const { formatCurrency, formatDate, formatPlaca, formatKm } = useFormatters();
const page = usePage<any>();
const canManageMaintenance = computed(() => {
    const role = page.props.auth?.user?.role || 'atendente';
    return ['admin', 'gestor_frota', 'atendente'].includes(role);
});
</script>

<template>
    <div class="overflow-hidden rounded-md border border-slate-200/80 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div v-if="pagination.data.length === 0" class="p-8">
            <EmptyState
                title="Nenhuma ordem de manutenção encontrada"
                description="Tente ajustar os filtros ou cadastrar uma nova ordem de serviço."
            />
        </div>

        <div v-else class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600 dark:text-slate-300">
                <thead class="border-b border-slate-200 bg-slate-50/75 text-xs font-semibold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-400">
                    <tr>
                        <th class="px-6 py-4">O.S. / Data</th>
                        <th class="px-6 py-4">Veículo</th>
                        <th class="px-6 py-4">Oficina / Fornecedor</th>
                        <th class="px-6 py-4">Serviço Executado</th>
                        <th class="px-6 py-4">Tipo</th>
                        <th class="px-6 py-4 text-right">Valor Total</th>
                        <th class="px-6 py-4 text-right">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <tr
                        v-for="order in pagination.data"
                        :key="order.id"
                        class="transition hover:bg-slate-50/80 dark:hover:bg-slate-800/40"
                    >
                        <!-- O.S. e Data -->
                        <td class="px-6 py-4">
                            <div class="font-mono font-bold text-slate-900 dark:text-white">
                                {{ order.numero_ordem || `#${order.id}` }}
                            </div>
                            <div class="text-xs text-slate-400">
                                {{ formatDate(order.data_servico) }}
                            </div>
                        </td>

                        <!-- Veículo -->
                        <td class="px-6 py-4">
                            <div v-if="order.veiculo" class="flex flex-wrap items-center gap-2">
                                <span class="rounded-sm border border-slate-300 bg-slate-50 px-1.5 py-0.5 font-mono text-[11px] font-bold text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                    {{ formatPlaca(order.veiculo.placa) }}
                                </span>
                                <span class="text-xs font-medium text-slate-700 dark:text-slate-300">
                                    {{ order.veiculo.modelo }}
                                </span>
                                <BaseBadge
                                    v-if="order.veiculo.status_oleo === 'VENCIDO'"
                                    variant="danger"
                                >
                                    Óleo Vencido
                                </BaseBadge>
                                <BaseBadge
                                    v-else-if="order.veiculo.status_oleo === 'ATENCAO'"
                                    variant="warning"
                                >
                                    Próx. Troca ({{ formatKm(order.veiculo.saldo_km || 0) }})
                                </BaseBadge>
                            </div>
                            <span v-else class="text-xs text-slate-400">Veículo removido</span>
                            <span v-if="order.km_momento" class="block text-[11px] font-mono text-slate-400">
                                Odômetro na O.S.: {{ formatKm(order.km_momento) }}
                            </span>
                        </td>

                        <!-- Oficina -->
                        <td class="px-6 py-4 font-medium text-slate-800 dark:text-slate-200">
                            {{ order.oficina_fornecedor }}
                        </td>

                        <!-- Descrição do Serviço -->
                        <td class="px-6 py-4">
                            <div class="max-w-md line-clamp-2 text-xs text-slate-700 dark:text-slate-300">
                                {{ order.servico_executado }}
                            </div>
                        </td>

                        <!-- Tipo (Preventiva/Corretiva) -->
                        <td class="px-6 py-4">
                            <BaseBadge :variant="order.tipo_manutencao === 'PREVENTIVA' ? 'info' : 'warning'">
                                {{ order.tipo_manutencao }}
                            </BaseBadge>
                        </td>

                        <!-- Valor Total -->
                        <td class="px-6 py-4 text-right font-mono font-bold text-slate-900 dark:text-white">
                            {{ formatCurrency(order.valor_total) }}
                        </td>

                        <!-- Ações -->
                        <td class="px-6 py-4 text-right">
                            <button
                                v-if="canManageMaintenance"
                                title="Excluir O.S."
                                class="rounded p-1.5 text-slate-400 hover:bg-slate-100 hover:text-rose-600 dark:hover:bg-slate-800 dark:hover:text-rose-400"
                                @click="$emit('delete', order)"
                            >
                                <Trash2 class="h-4 w-4" />
                            </button>
                            <span v-else class="text-xs text-slate-400 italic">
                                Somente visualização
                            </span>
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
                Exibindo <span class="font-medium text-slate-700 dark:text-slate-200">{{ pagination.data.length }}</span> de <span class="font-medium text-slate-700 dark:text-slate-200">{{ pagination.total }}</span> ordens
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
